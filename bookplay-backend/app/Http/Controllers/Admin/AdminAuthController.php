<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OtpCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    private const PURPOSE = 'admin_login';

    private const SESSION_USER = 'admin_otp_user_id';

    private const SESSION_REMEMBER = 'admin_otp_remember';

    private const SESSION_SENT_AT = 'admin_otp_sent_at';

    public function create(): View
    {
        return view('admin.auth.login');
    }

    /** Langkah 1: email + kata sandi. Sesi login baru dibuat setelah OTP benar. */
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

        try {
            $this->issueCode($user, $request->ip());
        } catch (\Throwable $exception) {
            Log::error('Admin OTP email failed', ['user_id' => $user->id, 'error' => $exception->getMessage()]);

            return back()->withErrors([
                'email' => 'Kode verifikasi gagal dikirim. Periksa konfigurasi email lalu coba lagi.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_USER, $user->id);
        $request->session()->put(self::SESSION_REMEMBER, $request->boolean('remember'));
        $request->session()->put(self::SESSION_SENT_AT, now()->getTimestamp());

        return redirect()->route('admin.otp.show')->with('status', 'Kode verifikasi dikirim ke '.$this->maskEmail($user->email).'.');
    }

    public function showOtp(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.otp', [
            'email' => $this->maskEmail($user->email),
            'resendIn' => $this->resendIn($request),
            'expiresIn' => (int) config('otp.ttl_minutes'),
        ]);
    }

    /** Langkah 2: verifikasi kode 6 digit. */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:'.(int) config('otp.length')]]);

        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('admin.login')->withErrors([
                'email' => 'Sesi verifikasi berakhir. Silakan masuk lagi.',
            ]);
        }

        $record = $this->latestCode($user);

        if ($record === null || $record->expires_at->isPast()) {
            return back()->withErrors(['code' => 'Kode sudah kedaluwarsa. Kirim ulang kode verifikasi.']);
        }

        $maxAttempts = (int) config('otp.max_attempts');
        if ($record->attempts >= $maxAttempts) {
            $this->clearPending($request);

            return redirect()->route('admin.login')->withErrors([
                'email' => 'Terlalu banyak percobaan. Silakan masuk lagi.',
            ]);
        }

        if (! Hash::check($request->string('code')->toString(), $record->code_hash)) {
            $record->increment('attempts');
            $remaining = max(0, $maxAttempts - $record->attempts);

            if ($remaining === 0) {
                $record->update(['consumed_at' => now()]);
                $this->clearPending($request);

                return redirect()->route('admin.login')->withErrors([
                    'email' => 'Terlalu banyak percobaan. Silakan masuk lagi.',
                ]);
            }

            return back()->withErrors(['code' => "Kode salah. Sisa {$remaining} percobaan."]);
        }

        $record->update(['consumed_at' => now()]);
        $remember = (bool) $request->session()->get(self::SESSION_REMEMBER, false);
        $this->clearPending($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        ActivityLogger::log('admin.login', 'Login admin berhasil (kata sandi + OTP).');

        return redirect()->intended(route('admin.dashboard'))->with('success', 'Berhasil masuk.');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('admin.login');
        }

        $resendIn = $this->resendIn($request);
        if ($resendIn > 0) {
            return back()->withErrors(['code' => "Tunggu {$resendIn} detik sebelum mengirim ulang kode."]);
        }

        try {
            $this->issueCode($user, $request->ip());
        } catch (\Throwable $exception) {
            Log::error('Admin OTP resend failed', ['user_id' => $user->id, 'error' => $exception->getMessage()]);

            return back()->withErrors(['code' => 'Gagal mengirim ulang kode. Coba lagi.']);
        }

        $request->session()->put(self::SESSION_SENT_AT, now()->getTimestamp());

        return redirect()->route('admin.otp.show')
            ->with('status', 'Kode verifikasi baru dikirim ke '.$this->maskEmail($user->email).'.');
    }

    public function cancelOtp(Request $request): RedirectResponse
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

    private function issueCode(User $user, ?string $ipAddress): void
    {
        $length = (int) config('otp.length');
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        EmailVerificationCode::query()
            ->where('email', $user->email)
            ->where('purpose', self::PURPOSE)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        EmailVerificationCode::create([
            'email' => $user->email,
            'code_hash' => Hash::make($code),
            'purpose' => self::PURPOSE,
            'attempts' => 0,
            'expires_at' => now()->addMinutes((int) config('otp.ttl_minutes')),
            'ip_address' => $ipAddress,
        ]);

        Mail::to($user->email)->send(new OtpCodeMail(
            $user->name,
            $code,
            (int) config('otp.ttl_minutes'),
            self::PURPOSE,
        ));
    }

    private function latestCode(User $user): ?EmailVerificationCode
    {
        return EmailVerificationCode::query()
            ->where('email', $user->email)
            ->where('purpose', self::PURPOSE)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();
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

    private function resendIn(Request $request): int
    {
        $sentAt = (int) $request->session()->get(self::SESSION_SENT_AT, 0);
        if ($sentAt === 0) {
            return 0;
        }

        $cooldown = (int) config('otp.resend_cooldown_seconds');

        return max(0, $cooldown - (now()->getTimestamp() - $sentAt));
    }

    private function clearPending(Request $request): void
    {
        $request->session()->forget([self::SESSION_USER, self::SESSION_REMEMBER, self::SESSION_SENT_AT]);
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
