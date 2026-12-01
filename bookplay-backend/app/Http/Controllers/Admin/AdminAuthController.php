<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\TwoFactorRecoveryCode;
use App\Models\User;
use App\Services\TotpService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Autentikasi administrator PlayBook.
 *
 * Langkah login: email + kata sandi, lalu kode 6 digit dari Google Authenticator (TOTP).
 * OTP email tidak lagi dipakai untuk login admin. Akun admin yang belum punya TOTP
 * diarahkan ke halaman aktivasi dan wajib menyelesaikannya sebelum masuk dasbor.
 */
class AdminAuthController extends Controller
{
    private const SESSION_USER = 'admin_2fa_user_id';

    private const SESSION_REMEMBER = 'admin_2fa_remember';

    private const SESSION_BRANCH = 'admin_2fa_branch';

    private const SESSION_ATTEMPTS = 'admin_2fa_attempts';

    private const SESSION_ENROLL_SECRET = 'admin_2fa_enroll_secret';

    private const SESSION_RECOVERY_CODES = 'admin_2fa_recovery_codes';

    private const MAX_ATTEMPTS = 5;

    private const RECOVERY_CODE_COUNT = 8;

    public function __construct(private readonly TotpService $totp) {}

    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function showRegister(): View
    {
        return view('admin.auth.register', [
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Pendaftaran akun admin baru. Setelah terdaftar, admin masuk lewat halaman login
     * seperti biasa (email + kata sandi) lalu mengaktifkan Google Authenticator.
     */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[\p{L} ]+$/u'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'access' => ['required', 'in:branch,super_admin'],
            'branch_id' => ['nullable', 'integer', 'min:1', 'exists:branches,id', 'required_if:access,branch'],
        ], [
            'name.regex' => 'Nama hanya boleh berisi huruf dan spasi.',
            'branch_id.required_if' => 'Pilih cabang untuk akun admin cabang.',
        ]);

        $isSuper = $data['access'] === 'super_admin';
        $email = mb_strtolower($data['email']);
        $branch = $isSuper ? null : Branch::query()->find((int) $data['branch_id']);
        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            if ($existing->role === 'user') {
                return back()->withErrors([
                    'email' => 'Email ini sudah dipakai akun pelanggan. Gunakan email lain untuk akun admin.',
                ])->withInput();
            }

            // Email yang sama boleh dipakai lagi untuk cabang lain, tetapi harus
            // dengan kata sandi akun tersebut (mencegah orang lain menambahkan cabang).
            if (! Hash::check($data['password'], (string) $existing->password)) {
                return back()->withErrors([
                    'email' => 'Email ini sudah terdaftar sebagai admin. Masukkan kata sandi akun yang sama untuk mendaftarkannya ke cabang lain.',
                ])->withInput();
            }

            if ($isSuper) {
                return back()->withErrors([
                    'email' => 'Email ini sudah punya akun admin. Masuk lewat halaman login, atau pakai email lain untuk super admin.',
                ])->withInput();
            }

            $existing->adminBranches()->syncWithoutDetaching([$branch->id]);

            if ($existing->branch_id === null && $existing->role === 'admin') {
                $existing->update(['branch_id' => $branch->id]);
            }

            ActivityLogger::log(
                'admin.register',
                "Email {$existing->email} didaftarkan sebagai admin {$branch->name}.",
                $existing
            );

            return redirect()->route('admin.login')->with([
                'success' => "Email {$existing->email} sekarang terdaftar untuk {$branch->name}. Masuk dengan kata sandi akun tersebut.",
                'registered_email' => $existing->email,
            ]);
        }

        $user = User::create([
            'name' => trim($data['name']),
            'email' => $email,
            'password' => $data['password'],
            'role' => $isSuper ? 'super_admin' : 'admin',
            'status' => 'active',
            'branch_id' => $isSuper ? null : $branch->id,
            'email_verified_at' => now(),
        ]);

        if (! $isSuper) {
            $user->adminBranches()->attach($branch->id);
        }

        ActivityLogger::log(
            'admin.register',
            "Akun admin baru didaftarkan: {$user->email} (".($isSuper ? 'super admin' : "admin {$branch->name}").').',
            $user
        );

        return redirect()->route('admin.login')->with([
            'success' => 'Akun admin berhasil dibuat. Masuk dengan email dan kata sandi tadi, lalu aktifkan Google Authenticator.',
            'registered_email' => $user->email,
        ]);
    }

    /**
     * Langkah 1: email + kata sandi. Belum ada sesi login penuh di titik ini —
     * pengguna hanya ditandai sebagai "menunggu verifikasi 2FA" di session.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', mb_strtolower($credentials['email']))
            ->whereIn('role', ['admin', 'super_admin'])
            ->where('status', 'active')
            ->first();

        if ($user === null || ! Hash::check($credentials['password'], (string) $user->password)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah, atau akun ini bukan admin aktif.'])
                ->onlyInput('email');
        }

        // Admin cabang tanpa cabang tidak boleh masuk mode "semua cabang".
        $branchId = $this->resolveBranchId($user);
        if (! $user->isSuperAdmin() && $branchId <= 0) {
            return back()
                ->withErrors(['email' => 'Akun ini belum terhubung ke cabang mana pun. Hubungi super admin untuk mendaftarkannya.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_USER, $user->id);
        $request->session()->put(self::SESSION_REMEMBER, $request->boolean('remember'));
        $request->session()->put(self::SESSION_BRANCH, $branchId);
        $request->session()->put(self::SESSION_ATTEMPTS, 0);
        $request->session()->forget([self::SESSION_ENROLL_SECRET, self::SESSION_RECOVERY_CODES]);

        return $user->hasTwoFactorEnabled()
            ? redirect()->route('admin.two-factor.show')
            : redirect()->route('admin.two-factor.setup')
                ->with('status', 'Aktifkan Google Authenticator dulu untuk mengamankan akun ini.');
    }

    /** Langkah 2: halaman kode Google Authenticator. */
    public function showChallenge(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.two-factor', [
            'email' => $this->maskEmail($user->email),
            'secondsRemaining' => $this->totp->secondsRemaining(),
            'period' => TotpService::PERIOD,
        ]);
    }

    /** Langkah 2: verifikasi kode TOTP (atau kode pemulihan). */
    public function verifyChallenge(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:'.TotpService::DIGITS],
        ], [
            'code.required' => 'Masukkan kode 6 digit dari Google Authenticator.',
            'code.digits' => 'Kode harus 6 digit angka.',
        ]);

        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('admin.login')->withErrors([
                'email' => 'Sesi verifikasi berakhir. Silakan masuk lagi.',
            ]);
        }

        $secret = (string) $user->two_factor_secret;

        if (! $user->hasTwoFactorEnabled() || $secret === '') {
            return redirect()->route('admin.two-factor.setup')
                ->with('status', 'Aktifkan Google Authenticator dulu untuk mengamankan akun ini.');
        }

        $slice = $this->totp->verify($secret, $request->string('code')->toString());

        if ($slice === null) {
            return $this->failedAttempt($request, 'Kode Google Authenticator salah atau sudah kedaluwarsa.');
        }

        // Kode dari langkah waktu yang sudah dipakai tidak boleh dipakai ulang.
        if ($user->two_factor_last_used_at !== null && $slice <= (int) $user->two_factor_last_used_at) {
            return $this->failedAttempt($request, 'Kode ini sudah pernah dipakai. Tunggu kode berikutnya (30 detik).');
        }

        $user->forceFill(['two_factor_last_used_at' => $slice])->save();

        return $this->completeLogin($request, $user);
    }

    /** Verifikasi kode pemulihan (sekali pakai) sebagai alternatif Google Authenticator. */
    public function verifyRecovery(Request $request): RedirectResponse
    {
        $request->validate([
            'recovery_code' => ['required', 'string', 'max:32'],
        ], [
            'recovery_code.required' => 'Masukkan salah satu kode pemulihan.',
        ]);

        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('admin.login')->withErrors([
                'email' => 'Sesi verifikasi berakhir. Silakan masuk lagi.',
            ]);
        }

        $input = strtoupper(trim((string) $request->input('recovery_code')));

        $record = $user->twoFactorRecoveryCodes()
            ->whereNull('used_at')
            ->get()
            ->first(fn (TwoFactorRecoveryCode $code) => Hash::check($input, $code->code_hash));

        if ($record === null) {
            return $this->failedAttempt($request, 'Kode pemulihan tidak dikenali atau sudah dipakai.', 'recovery_code');
        }

        $record->forceFill(['used_at' => now()])->save();

        ActivityLogger::log('admin.2fa.recovery', "Kode pemulihan dipakai untuk masuk: {$user->email}.", $user);

        return $this->completeLogin($request, $user);
    }

    /** Halaman aktivasi Google Authenticator (QR + kode konfirmasi pertama). */
    public function showSetup(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request) ?? $request->user();

        if ($user === null || ! $user->requiresTwoFactor()) {
            return redirect()->route('admin.login');
        }

        if ($user->hasTwoFactorEnabled() && $request->user() !== null) {
            return redirect()->route('admin.dashboard')->with('success', 'Google Authenticator sudah aktif.');
        }

        $secret = (string) $request->session()->get(self::SESSION_ENROLL_SECRET, '');

        if ($secret === '') {
            $secret = $this->totp->generateSecret();
            $request->session()->put(self::SESSION_ENROLL_SECRET, $secret);
        }

        return view('admin.auth.two-factor-setup', [
            'email' => $user->email,
            'secret' => $this->totp->formatSecretForDisplay($secret),
            'otpauthUri' => $this->totp->provisioningUri($secret, $user->email),
        ]);
    }

    /** Konfirmasi aktivasi: kode pertama dari Google Authenticator. */
    public function confirmSetup(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:'.TotpService::DIGITS],
        ], [
            'code.required' => 'Masukkan kode 6 digit dari Google Authenticator.',
            'code.digits' => 'Kode harus 6 digit angka.',
        ]);

        $user = $this->pendingUser($request) ?? $request->user();

        if ($user === null || ! $user->requiresTwoFactor()) {
            return redirect()->route('admin.login');
        }

        $secret = (string) $request->session()->get(self::SESSION_ENROLL_SECRET, '');

        if ($secret === '') {
            return redirect()->route('admin.two-factor.setup')
                ->withErrors(['code' => 'Sesi aktivasi berakhir. Muat ulang halaman untuk QR baru.']);
        }

        $slice = $this->totp->verify($secret, $request->string('code')->toString());

        if ($slice === null) {
            return back()->withErrors([
                'code' => 'Kode tidak cocok. Pastikan waktu ponsel otomatis dan coba kode terbaru.',
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_used_at' => $slice,
        ])->save();

        $codes = $this->issueRecoveryCodes($user);

        $request->session()->forget(self::SESSION_ENROLL_SECRET);
        $request->session()->put(self::SESSION_RECOVERY_CODES, $codes);

        ActivityLogger::log('admin.2fa.enabled', "Google Authenticator diaktifkan untuk {$user->email}.", $user);

        // Kode pemulihan ditampilkan sekali sebelum masuk ke dasbor.
        return $this->completeLogin($request, $user, 'admin.two-factor.recovery-codes');
    }

    /** Tampilkan kode pemulihan sekali saja, tepat setelah aktivasi. */
    public function showRecoveryCodes(Request $request): View|RedirectResponse
    {
        $codes = (array) $request->session()->get(self::SESSION_RECOVERY_CODES, []);

        if ($codes === []) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.two-factor-recovery-codes', ['codes' => $codes]);
    }

    public function dismissRecoveryCodes(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_RECOVERY_CODES);

        return redirect()->route('admin.dashboard')->with('success', 'Google Authenticator aktif. Simpan kode pemulihan di tempat aman.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->clearPending($request);

        return redirect()->route('admin.login');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    /**
     * Buat ulang kode pemulihan (dipakai super admin saat mereset 2FA akun staf).
     *
     * @return list<string> kode dalam bentuk plaintext, hanya ditampilkan sekali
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

    /** Catat percobaan gagal; setelah batas tercapai sesi verifikasi dibatalkan. */
    private function failedAttempt(Request $request, string $message, string $field = 'code'): RedirectResponse
    {
        $attempts = (int) $request->session()->get(self::SESSION_ATTEMPTS, 0) + 1;

        if ($attempts >= self::MAX_ATTEMPTS) {
            $this->clearPending($request);

            return redirect()->route('admin.login')->withErrors([
                'email' => 'Terlalu banyak percobaan kode. Silakan masuk kembali.',
            ]);
        }

        $request->session()->put(self::SESSION_ATTEMPTS, $attempts);
        $remaining = self::MAX_ATTEMPTS - $attempts;

        return back()->withErrors([$field => "{$message} Sisa percobaan: {$remaining}."]);
    }

    private function completeLogin(Request $request, User $user, ?string $redirectRoute = null): RedirectResponse
    {
        $remember = (bool) $request->session()->get(self::SESSION_REMEMBER, false);
        $branchId = (int) $request->session()->get(self::SESSION_BRANCH, 0);

        $this->clearPending($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        // 0 = super admin melihat semua cabang; selain itu cabang akun menjadi aktif.
        $request->session()->put('admin_active_branch_id', $branchId);

        ActivityLogger::log('admin.login', 'Login admin berhasil (kata sandi + Google Authenticator).');

        if ($redirectRoute !== null) {
            return redirect()->route($redirectRoute);
        }

        return redirect()->intended(route('admin.dashboard'))->with('success', 'Berhasil masuk.');
    }

    /** 0 untuk super admin (semua cabang), selain itu cabang tempat akun terdaftar. */
    private function resolveBranchId(User $user): int
    {
        if ($user->isSuperAdmin()) {
            return 0;
        }

        return (int) ($user->branch_id ?? $user->adminBranches()->value('branches.id'));
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get(self::SESSION_USER);
        if ($id === null) {
            return null;
        }

        $user = User::query()
            ->whereIn('role', ['admin', 'super_admin'])
            ->where('status', 'active')
            ->find((int) $id);

        if ($user === null) {
            $this->clearPending($request);
        }

        return $user;
    }

    private function clearPending(Request $request): void
    {
        $request->session()->forget([
            self::SESSION_USER,
            self::SESSION_REMEMBER,
            self::SESSION_BRANCH,
            self::SESSION_ATTEMPTS,
            self::SESSION_ENROLL_SECRET,
        ]);
    }

    private function maskEmail(string $email): string
    {
        $name = strstr($email, '@', true) ?: $email;
        $domain = strstr($email, '@') ?: '';

        if (mb_strlen($name) <= 1) {
            return $email;
        }

        return mb_substr($name, 0, 1).str_repeat('*', max(1, mb_strlen($name) - 1)).$domain;
    }
}
