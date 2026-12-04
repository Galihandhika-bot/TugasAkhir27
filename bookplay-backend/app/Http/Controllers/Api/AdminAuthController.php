<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TwoFactorRecoveryCode;
use App\Models\User;
use App\Services\TotpService;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Login administrator untuk aplikasi mobile.
 *
 * Alur sama dengan web: kata sandi -> kode Google Authenticator (TOTP).
 * Bedanya, langkah pertama menerbitkan token sementara ber-ability
 * `two-factor:pending` yang tidak bisa dipakai membuka endpoint admin.
 */
class AdminAuthController extends Controller
{
    private const ABILITY_ADMIN = 'admin';

    private const ABILITY_PENDING = 'two-factor:pending';

    private const CHALLENGE_NAME = 'admin-2fa-challenge';

    private const TOKEN_NAME = 'admin-mobile';

    private const CHALLENGE_TTL_MINUTES = 5;

    private const TOKEN_TTL_DAYS = 30;

    private const ENROLL_TTL_MINUTES = 10;

    private const ENROLL_CACHE_PREFIX = 'admin:2fa:setup:';

    private const RECOVERY_CODE_COUNT = 8;

    public function __construct(private readonly TotpService $totp) {}

    /** Langkah 1: email + kata sandi. Tidak memberi akses apa pun selain verifikasi 2FA. */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', mb_strtolower($credentials['email']))
            ->first();

        if ($user === null || ! Hash::check($credentials['password'], (string) $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi salah.',
                'error' => 'invalid_credentials',
            ], 401);
        }

        // Akun pelanggan tidak boleh memakai jalur admin, walau kata sandinya benar.
        if (! in_array($user->role, ['admin', 'super_admin'], true) || $user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini bukan admin aktif. Gunakan aplikasi pelanggan.',
                'error' => 'admin_requires_console',
            ], 422);
        }

        if (! $user->isSuperAdmin() && $this->resolveBranchId($user) <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini belum terhubung ke cabang mana pun. Hubungi super admin.',
                'error' => 'admin_without_branch',
            ], 422);
        }

        $enrolled = $user->hasTwoFactorEnabled();

        return response()->json([
            'success' => true,
            'data' => [
                'two_factor_required' => $enrolled,
                'two_factor_setup_required' => ! $enrolled,
                'challenge_token' => $this->issueChallengeToken($user),
                'expires_in' => self::CHALLENGE_TTL_MINUTES * 60,
            ],
        ]);
    }

    /** Langkah 2: kode Google Authenticator. Berhasil -> token admin sungguhan. */
    public function twoFactor(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'digits:'.TotpService::DIGITS],
        ]);

        $user = $request->user();

        if ($user === null || ! $user->isAdmin()) {
            return $this->forbidden();
        }

        if (! $user->hasTwoFactorEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'Aktifkan Google Authenticator dulu untuk akun ini.',
                'error' => 'two_factor_setup_required',
            ], 422);
        }

        $slice = $this->totp->verify((string) $user->two_factor_secret, $request->string('code')->toString());

        if ($slice === null) {
            return $this->invalidCode('Kode Google Authenticator salah atau sudah kedaluwarsa.');
        }

        // Kode dari langkah waktu yang sudah dipakai tidak boleh dipakai ulang.
        if ($user->two_factor_last_used_at !== null && $slice <= (int) $user->two_factor_last_used_at) {
            return $this->invalidCode('Kode ini sudah pernah dipakai. Tunggu kode berikutnya (30 detik).');
        }

        return $this->completeLogin($request, $user, $slice);
    }

    /** Alternatif bila ponsel hilang: kode pemulihan sekali pakai. */
    public function recovery(Request $request): JsonResponse
    {
        $request->validate([
            'recovery_code' => ['required', 'string', 'max:32'],
        ]);

        $user = $request->user();

        if ($user === null || ! $user->isAdmin()) {
            return $this->forbidden();
        }

        $input = strtoupper(trim((string) $request->input('recovery_code')));

        $record = $user->twoFactorRecoveryCodes()
            ->whereNull('used_at')
            ->get()
            ->first(fn (TwoFactorRecoveryCode $code) => Hash::check($input, $code->code_hash));

        if ($record === null) {
            return $this->invalidCode(
                'Kode pemulihan tidak dikenali atau sudah dipakai.',
                'recovery_code'
            );
        }

        $record->forceFill(['used_at' => now()])->save();

        ActivityLogger::log(
            'admin.2fa.recovery',
            "Kode pemulihan dipakai untuk masuk dari mobile: {$user->email}.",
            $user
        );

        return $this->completeLogin($request, $user);
    }

    /** Aktivasi Google Authenticator: kembalikan secret + URI otpauth untuk QR. */
    public function setupShow(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user === null || ! $user->requiresTwoFactor()) {
            return $this->forbidden();
        }

        if ($user->hasTwoFactorEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'Google Authenticator sudah aktif untuk akun ini.',
                'error' => 'two_factor_already_enabled',
            ], 422);
        }

        $secret = $this->enrollSecret($request, $user);

        return response()->json([
            'success' => true,
            'data' => [
                'secret' => $this->totp->formatSecretForDisplay($secret),
                'otpauth_uri' => $this->totp->provisioningUri($secret, $user->email),
                'expires_in' => self::ENROLL_TTL_MINUTES * 60,
            ],
        ]);
    }

    /** Konfirmasi aktivasi: kode pertama dari aplikasi authenticator. */
    public function setupConfirm(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'digits:'.TotpService::DIGITS],
        ]);

        $user = $request->user();

        if ($user === null || ! $user->requiresTwoFactor()) {
            return $this->forbidden();
        }

        $cacheKey = $this->enrollCacheKey($request, $user);
        $secret = Cache::get($cacheKey);

        if (! is_string($secret) || $secret === '') {
            return response()->json([
                'success' => false,
                'message' => 'Sesi aktivasi berakhir. Minta QR baru lalu coba lagi.',
                'error' => 'setup_expired',
            ], 422);
        }

        $slice = $this->totp->verify($secret, $request->string('code')->toString());

        if ($slice === null) {
            return $this->invalidCode('Kode tidak cocok. Pastikan waktu ponsel otomatis dan coba kode terbaru.');
        }

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_used_at' => $slice,
        ])->save();

        $recoveryCodes = $this->issueRecoveryCodes($user);

        Cache::forget($cacheKey);

        ActivityLogger::log(
            'admin.2fa.enabled',
            "Google Authenticator diaktifkan dari mobile untuk {$user->email}.",
            $user
        );

        $response = $this->completeLogin($request, $user);
        $payload = $response->getData(true);

        // Kode pemulihan hanya ditampilkan sekali, tepat setelah aktivasi.
        $payload['data']['recovery_codes'] = $recoveryCodes;

        return response()->json($payload);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token !== null) {
            $token->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar dari perangkat ini.',
        ]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user === null) {
            return $this->forbidden();
        }

        $revoked = $user->tokens()->delete();

        ActivityLogger::log('admin.logout_all', "Semua token admin dicabut untuk {$user->email}.");

        return response()->json([
            'success' => true,
            'message' => 'Semua perangkat telah dikeluarkan.',
            'data' => ['revoked' => $revoked],
        ]);
    }

    private function completeLogin(Request $request, User $user, ?int $usedSlice = null): JsonResponse
    {
        $pending = $request->user()?->currentAccessToken();

        if ($usedSlice !== null) {
            $user->forceFill(['two_factor_last_used_at' => $usedSlice])->save();
        }

        $branchId = (int) ($pending->branch_id ?? $this->resolveBranchId($user));

        $plainTextToken = $this->issueAdminToken($user, $branchId);

        // Token setengah jadi tidak boleh dipakai lagi setelah verifikasi.
        if ($pending !== null) {
            $pending->delete();
        }

        ActivityLogger::log(
            'admin.login',
            'Login admin berhasil dari aplikasi mobile (kata sandi + Google Authenticator).'
        );

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $plainTextToken,
                'token_type' => 'Bearer',
                'branch_id' => $branchId,
                'user' => $this->userPayload($user),
            ],
        ]);
    }

    private function issueChallengeToken(User $user): string
    {
        return $user->createToken(
            self::CHALLENGE_NAME,
            [self::ABILITY_PENDING],
            now()->addMinutes(self::CHALLENGE_TTL_MINUTES)
        )->plainTextToken;
    }

    private function issueAdminToken(User $user, int $branchId): string
    {
        $issued = $user->createToken(
            self::TOKEN_NAME,
            [self::ABILITY_ADMIN],
            now()->addDays(self::TOKEN_TTL_DAYS)
        );

        // Kolom tambahan di personal_access_tokens: cabang aktif token ini.
        $issued->accessToken->forceFill(['branch_id' => $branchId])->save();

        return $issued->plainTextToken;
    }

    /** 0 untuk super admin (gabungan semua cabang), selain itu cabang akun. */
    private function resolveBranchId(User $user): int
    {
        if ($user->isSuperAdmin()) {
            return 0;
        }

        return (int) ($user->branch_id ?? $user->adminBranches()->value('branches.id'));
    }

    private function enrollSecret(Request $request, User $user): string
    {
        $cacheKey = $this->enrollCacheKey($request, $user);
        $secret = Cache::get($cacheKey);

        if (! is_string($secret) || $secret === '') {
            $secret = $this->totp->generateSecret();
            Cache::put($cacheKey, $secret, now()->addMinutes(self::ENROLL_TTL_MINUTES));
        }

        return $secret;
    }

    /** Secret aktivasi terikat ke user + token challenge, bukan ke sesi. */
    private function enrollCacheKey(Request $request, User $user): string
    {
        $tokenId = $request->user()?->currentAccessToken()?->getKey() ?? 'none';

        return self::ENROLL_CACHE_PREFIX.$user->getKey().':'.$tokenId;
    }

    /**
     * @return list<string>
     */
    private function issueRecoveryCodes(User $user): array
    {
        $user->twoFactorRecoveryCodes()->delete();

        $codes = [];

        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $code = $this->totp->generateRecoveryCode();
            $codes[] = $code;

            TwoFactorRecoveryCode::create([
                'user_id' => $user->id,
                'code_hash' => Hash::make($code),
            ]);
        }

        return $codes;
    }

    /**
     * @return array<string, mixed>
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'branch_id' => $user->branchId(),
            'is_super_admin' => $user->isSuperAdmin(),
        ];
    }

    private function invalidCode(string $message, string $field = 'code'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => [$field => [$message]],
        ], 422);
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Forbidden.',
        ], 403);
    }
}
