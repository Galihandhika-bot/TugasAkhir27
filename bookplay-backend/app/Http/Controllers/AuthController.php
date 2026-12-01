<?php

namespace App\Http\Controllers;

use App\Mail\OtpCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Services\TurnstileService;
use Google_Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'min:2', 'max:255',
                // Nama hanya huruf dan spasi: tanpa angka, tanda baca, atau simbol.
                'regex:/^[\p{L} ]+$/u',
            ],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $email = Str::lower($validated['email']);

        // Cabang asal dipakai agar admin cabang bisa melihat akun baru sebelum
        // pelanggan melakukan booking pertama. Tanpa pilihan cabang, akun bersifat
        // bersama (branch_id NULL) dan terlihat oleh semua admin cabang.
        $branchId = $validated['branch_id'] ?? null;

        $user = User::create([
            'name' => $validated['name'],
            'email' => $email,
            'password' => $validated['password'],
            'role' => 'user',
            'status' => 'pending',
            'branch_id' => $branchId,
        ]);

        try {
            $code = $this->issueOtp($email, $request->ip());
            $this->sendOtpMail($user, $code);
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim OTP registrasi.', ['email' => $email, 'error' => $e->getMessage()]);
            EmailVerificationCode::where('email', $email)->delete();
            $user->delete();

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim kode OTP. Silakan coba lagi.',
                'error' => 'otp_send_failed',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP telah dikirim ke email Anda.',
            'data' => $this->otpPayload($email),
        ], 201);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
        ]);

        $email = Str::lower($validated['email']);
        $user = User::where('email', $email)->first();

        if ($user === null) {
            return $this->otpError('otp_not_found', 'Kode OTP tidak ditemukan. Silakan kirim ulang kode.', 422);
        }

        // Akun admin tidak boleh mendapat token Sanctum dari alur pelanggan.
        if ($user->requiresTwoFactor()) {
            return $this->otpError(
                'admin_requires_console',
                'Akun administrator harus masuk lewat konsol admin dengan kode Google Authenticator.',
                422
            );
        }

        if ($user->status === 'active' && $this->latestPendingCode($email) === null) {
            return $this->otpError('already_verified', 'Email sudah terverifikasi. Silakan masuk.', 422);
        }

        // Kode bisa berasal dari registrasi atau dari verifikasi login Google.
        $record = $this->latestPendingCode($email);

        if ($record === null) {
            return $this->otpError('otp_not_found', 'Kode OTP tidak ditemukan. Silakan kirim ulang kode.', 422);
        }

        if ($record->isExpired()) {
            $record->update(['consumed_at' => now()]);

            return $this->otpError('otp_expired', 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode.', 422);
        }

        if ($record->attempts >= (int) config('otp.max_attempts')) {
            $record->update(['consumed_at' => now()]);

            return $this->otpError('otp_too_many_attempts', 'Terlalu banyak percobaan. Silakan kirim ulang kode.', 422);
        }

        if (! Hash::check($validated['code'], $record->code_hash)) {
            $record->increment('attempts');
            $record->refresh();

            $remaining = max(0, (int) config('otp.max_attempts') - $record->attempts);
            if ($remaining === 0) {
                return $this->otpError('otp_too_many_attempts', 'Terlalu banyak percobaan. Silakan kirim ulang kode.', 422);
            }

            return $this->otpError('otp_invalid', "Kode OTP salah. Sisa percobaan: {$remaining}.", 422);
        }

        DB::transaction(function () use ($record, $user): void {
            $record->update(['consumed_at' => now()]);

            // Kode registrasi/login mengaktifkan akun; kode Google hanya memverifikasi sesi.
            if (in_array($record->purpose, ['register', 'login'], true) && $user->status !== 'active') {
                $user->update([
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Email berhasil diverifikasi.',
            'data' => $this->authenticatedData($user->fresh()),
        ]);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = Str::lower($validated['email']);
        $user = User::where('email', $email)->first();

        // Menentukan jenis kode berdasarkan kode terakhir: registrasi, login, atau login Google.
        $latestAny = EmailVerificationCode::query()
            ->where('email', $email)
            ->latest('id')
            ->first();
        $purpose = $latestAny?->purpose ?? 'register';

        $canSend = $user !== null && (in_array($purpose, ['login', 'google_login'], true)
            ? $user->status === 'active'
            : $user->status === 'pending');

        if (! $canSend) {
            return response()->json([
                'success' => true,
                'message' => 'Jika email terdaftar, kode OTP baru telah dikirim.',
                'data' => $this->otpPayload($email),
            ]);
        }

        $latest = EmailVerificationCode::query()
            ->where('email', $email)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        $cooldown = (int) config('otp.resend_cooldown_seconds');
        if ($latest !== null) {
            $elapsed = (int) $latest->created_at->diffInSeconds(now());
            if ($elapsed < $cooldown) {
                $retryAfter = max(1, $cooldown - $elapsed);

                return response()->json([
                    'success' => false,
                    'message' => "Tunggu {$retryAfter} detik sebelum mengirim ulang kode.",
                    'error' => 'otp_cooldown',
                    'retry_after' => $retryAfter,
                ], 422);
            }
        }

        try {
            $code = $this->issueOtp($email, $request->ip(), $purpose);
            $this->sendOtpMail($user, $code);
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim ulang OTP.', ['email' => $email, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim ulang kode OTP. Silakan coba lagi.',
                'error' => 'otp_send_failed',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP baru telah dikirim ke email Anda.',
            'data' => $this->otpPayload($email),
        ]);
    }

    /**
     * Kirim kode atur ulang sandi. Respons selalu sama supaya tidak membocorkan
     * apakah email terdaftar atau tidak.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = Str::lower($validated['email']);
        $user = User::where('email', $email)->where('status', 'active')->first();
        $cooldown = (int) config('otp.resend_cooldown_seconds');

        if ($user !== null) {
            $lastCode = EmailVerificationCode::query()
                ->where('email', $email)
                ->where('purpose', 'reset_password')
                ->latest('id')
                ->first();

            $wait = $lastCode === null
                ? 0
                : max(0, $cooldown - (int) $lastCode->created_at->diffInSeconds(now()));

            if ($wait === 0) {
                $code = $this->issueOtp($email, $request->ip(), 'reset_password');
                $this->sendOtpMail($user, $code, 'reset_password');
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Kalau email terdaftar, kode atur ulang sudah dikirim. Periksa kotak masuk.',
            'data' => $this->otpPayload($email),
        ]);
    }

    /**
     * Verifikasi kode lalu ganti sandi. Semua sesi lama dicabut supaya
     * perangkat lain harus masuk ulang.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $email = Str::lower($validated['email']);
        $user = User::where('email', $email)->where('status', 'active')->first();

        if ($user === null) {
            return $this->otpError('otp_not_found', 'Kode OTP tidak ditemukan. Kata sandi belum diubah, silakan minta kode baru.', 422);
        }

        $record = EmailVerificationCode::query()
            ->where('email', $email)
            ->where('purpose', 'reset_password')
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($record === null) {
            return $this->otpError('otp_not_found', 'Kode OTP tidak ditemukan. Kata sandi belum diubah, silakan minta kode baru.', 422);
        }

        if ($record->isExpired()) {
            $record->update(['consumed_at' => now()]);

            return $this->otpError('otp_expired', 'Kode OTP sudah kedaluwarsa. Kata sandi belum diubah, silakan minta kode baru.', 422);
        }

        if ($record->attempts >= (int) config('otp.max_attempts')) {
            $record->update(['consumed_at' => now()]);

            return $this->otpError('otp_too_many_attempts', 'Terlalu banyak percobaan salah. Kata sandi belum diubah, silakan minta kode baru.', 422);
        }

        if (! Hash::check($validated['code'], $record->code_hash)) {
            $record->increment('attempts');
            $record->refresh();

            $remaining = max(0, (int) config('otp.max_attempts') - $record->attempts);
            if ($remaining === 0) {
                return $this->otpError('otp_too_many_attempts', 'Terlalu banyak percobaan salah. Kata sandi belum diubah, silakan minta kode baru.', 422);
            }

            return $this->otpError('otp_invalid', "Kode OTP salah. Kata sandi belum diubah. Sisa percobaan: {$remaining}.", 422);
        }

        DB::transaction(function () use ($record, $user, $validated): void {
            $record->update(['consumed_at' => now()]);
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();

            $user->tokens()->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.',
            // Klien memakai keberadaan `data` untuk memastikan perubahan benar-benar terjadi.
            'data' => ['message' => 'Kata sandi berhasil diperbarui.'],
        ]);
    }

    public function login(Request $request, TurnstileService $turnstile): JsonResponse
    {
        // Captcha diperiksa lebih dulu supaya tebakan email/kata sandi tetap dibatasi.
        $captchaToken = $request->input('cf-turnstile-response', $request->input('turnstile_token'));

        if ($turnstile->enabled() && blank($captchaToken)) {
            return response()->json([
                'success' => false,
                'message' => 'Selesaikan verifikasi keamanan (captcha) terlebih dahulu.',
                'error' => 'captcha_required',
            ], 422);
        }

        if (! $turnstile->verify(is_string($captchaToken) ? $captchaToken : null, $request->ip())) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi keamanan gagal atau sudah kedaluwarsa. Muat ulang captcha lalu coba lagi.',
                'error' => 'captcha_failed',
            ], 422);
        }

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', Str::lower($validated['email']))->first();
        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi salah.'],
            ]);
        }

        if (! in_array($user->status, ['pending', 'active'], true)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi salah.'],
            ]);
        }

        // Akun administrator wajib lewat konsol admin + Google Authenticator.
        // Endpoint pelanggan tidak boleh menerbitkan token untuk akun admin (itu jalur pintas 2FA).
        if ($user->requiresTwoFactor()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun administrator harus masuk lewat konsol admin dengan kode Google Authenticator.',
                'error' => 'admin_requires_console',
            ], 422);
        }

        // Login selalu dua langkah: kata sandi + captcha, lalu kode OTP ke email.
        try {
            $code = $this->issueOtp($user->email, $request->ip(), 'login');
            $this->sendOtpMail($user, $code, 'login');
        } catch (\Throwable $exception) {
            Log::error('Gagal mengirim OTP login.', ['email' => $user->email, 'error' => $exception->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Kode verifikasi gagal dikirim. Periksa konfigurasi email lalu coba lagi.',
                'error' => 'otp_send_failed',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kode verifikasi dikirim ke email Anda.',
            'data' => $this->otpPayload($user->email),
        ]);
    }

    /**
     * Halaman widget Turnstile untuk WebView di aplikasi Android.
     * Token hasil tantangan dikirim balik lewat jembatan JavaScript "AndroidTurnstile".
     */
    public function turnstileWidget(TurnstileService $turnstile): View
    {
        return view('turnstile.widget', ['siteKey' => $turnstile->siteKey()]);
    }

    public function googleLogin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:2048'],
        ]);

        if (blank(config('services.google.client_id'))) {
            return response()->json([
                'success' => false,
                'message' => 'Login Google belum diaktifkan admin. Gunakan email dan kata sandi.',
                'error' => 'google_not_configured',
            ], 422);
        }

        $googleClient = new Google_Client;
        $googleClient->setClientId(config('services.google.client_id'));
        $googleClient->addScope('openid');
        $googleClient->addScope('email');
        $googleClient->addScope('profile');

        try {
            $payload = $googleClient->verifyIdToken($validated['id_token']);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Google token validation failed.',
                'error' => 'invalid_token',
            ], 422);
        }

        if ($payload === null) {
            return response()->json([
                'message' => 'Google token validation failed.',
                'error' => 'invalid_token',
            ], 422);
        }

        $email = $payload['email'] ?? null;
        $googleSub = $payload['sub'] ?? null;
        $emailVerified = $payload['email_verified'] ?? false;
        // Nama dari akun Google; tidak lagi memakai potongan email sebagai nama.
        $name = trim((string) ($payload['name'] ?? ''));

        if ($email === null || $googleSub === null) {
            return response()->json([
                'message' => 'Google token is missing required claims.',
                'error' => 'invalid_token',
            ], 422);
        }

        if ($emailVerified !== true && $emailVerified !== 'true') {
            return response()->json([
                'message' => 'Email is not verified by Google.',
                'error' => 'email_not_verified',
            ], 422);
        }

        // Akun administrator wajib lewat konsol admin + Google Authenticator.
        // Tanpa penjagaan ini, login Google di aplikasi bisa melewati 2FA admin.
        $adminAccount = User::query()
            ->where('email', mb_strtolower((string) $email))
            ->whereIn('role', ['admin', 'super_admin'])
            ->exists();

        if ($adminAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Akun administrator harus masuk lewat konsol admin dengan kode Google Authenticator.',
                'error' => 'admin_requires_console',
            ], 422);
        }

        $user = \DB::transaction(function () use ($email, $googleSub, $name) {
            $existingBySub = User::where('google_sub', $googleSub)->first();
            if ($existingBySub !== null) {
                if ($existingBySub->status !== 'active') {
                    throw ValidationException::withMessages([
                        'email' => ['Account is not active.'],
                    ]);
                }

                return $existingBySub;
            }

            $existingByEmail = User::where('email', $email)->first();
            if ($existingByEmail !== null) {
                if ($existingByEmail->status !== 'active') {
                    throw ValidationException::withMessages([
                        'email' => ['Account is not active.'],
                    ]);
                }
                if ($existingByEmail->google_sub !== null) {
                    throw ValidationException::withMessages([
                        'email' => ['This email is already linked to another Google account.'],
                    ]);
                }
                $existingByEmail->update(['google_sub' => $googleSub]);

                if ($existingByEmail->name === '' && $name !== '') {
                    $existingByEmail->update(['name' => $name]);
                }

                return $existingByEmail;
            }

            return User::create([
                'name' => $name !== '' ? $name : 'Player',
                'email' => $email,
                'google_sub' => $googleSub,
                'password' => Hash::make(Str::random(32)),
                'role' => 'user',
                'status' => 'active',
                'email_verified_at' => now(),
            ]);
        });

        try {
            $code = $this->issueOtp($user->email, $request->ip(), 'google_login');
            $this->sendOtpMail($user, $code);
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim OTP login Google.', ['email' => $user->email, 'error' => $e->getMessage()]);
            EmailVerificationCode::query()
                ->where('email', $user->email)
                ->where('purpose', 'google_login')
                ->whereNull('consumed_at')
                ->delete();

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim kode OTP. Silakan coba lagi.',
                'error' => 'otp_send_failed',
            ], 502);
        }

        // Token baru diterbitkan setelah kode OTP diverifikasi (di /auth/verify-otp).
        return response()->json([
            'success' => true,
            'message' => 'Kode OTP telah dikirim ke email Anda.',
            'requires_otp' => true,
            'data' => $this->otpPayload($user->email),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    private function issueOtp(string $email, ?string $ipAddress, string $purpose = 'register'): string
    {
        $length = (int) config('otp.length');
        $ttlMinutes = (int) config('otp.ttl_minutes');

        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        EmailVerificationCode::query()
            ->where('email', $email)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        EmailVerificationCode::create([
            'email' => $email,
            'code_hash' => Hash::make($code),
            'purpose' => $purpose,
            'attempts' => 0,
            'expires_at' => now()->addMinutes($ttlMinutes),
            'ip_address' => $ipAddress,
        ]);

        return $code;
    }

    private function sendOtpMail(User $user, string $code, string $purpose = 'register'): void
    {
        Mail::to($user->email)->send(new OtpCodeMail(
            $user->name,
            $code,
            (int) config('otp.ttl_minutes'),
            $purpose,
        ));
    }

    /**
     * Kode OTP terakhir yang belum dipakai, apa pun tujuannya
     * (registrasi maupun verifikasi login Google).
     */
    private function latestPendingCode(string $email): ?EmailVerificationCode
    {
        return EmailVerificationCode::query()
            ->where('email', $email)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();
    }

    /**
     * @return array{email: string, expires_in: int, resend_cooldown: int}
     */
    private function otpPayload(string $email): array
    {
        return [
            'email' => $email,
            'expires_in' => (int) config('otp.ttl_minutes') * 60,
            'resend_cooldown' => (int) config('otp.resend_cooldown_seconds'),
        ];
    }

    private function otpError(string $error, string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error' => $error,
        ], $status);
    }

    /**
     * @return array{user: User, token: string}
     */
    private function authenticatedData(User $user): array
    {
        return [
            'user' => $user,
            'token' => $user->createToken('android')->plainTextToken,
        ];
    }
}
