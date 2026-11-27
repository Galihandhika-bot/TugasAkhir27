<?php

namespace App\Http\Controllers;

use App\Mail\OtpCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Google_Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = Str::lower($validated['email']);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $email,
            'password' => $validated['password'],
            'role' => 'user',
            'status' => 'pending',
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

        if ($user->status === 'active') {
            return $this->otpError('already_verified', 'Email sudah terverifikasi. Silakan masuk.', 422);
        }

        $record = EmailVerificationCode::query()
            ->where('email', $email)
            ->where('purpose', 'register')
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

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
            $user->update([
                'status' => 'active',
                'email_verified_at' => now(),
            ]);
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

        if ($user === null || $user->status !== 'pending') {
            return response()->json([
                'success' => true,
                'message' => 'Jika email terdaftar, kode OTP baru telah dikirim.',
                'data' => $this->otpPayload($email),
            ]);
        }

        $latest = EmailVerificationCode::query()
            ->where('email', $email)
            ->where('purpose', 'register')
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
            $code = $this->issueOtp($email, $request->ip());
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

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', Str::lower($validated['email']))->first();
        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->status === 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Email belum diverifikasi. Silakan verifikasi kode OTP atau kirim ulang kode.',
                'error' => 'email_not_verified',
                'data' => $this->otpPayload($user->email),
            ], 422);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return response()->json([
            'data' => $this->authenticatedData($user),
        ]);
    }

    public function googleLogin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:2048'],
        ]);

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
        $name = $payload['name'] ?? ($email ? explode('@', $email)[0] : 'Google User');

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

                return $existingByEmail;
            }

            return User::create([
                'name' => $name,
                'email' => $email,
                'google_sub' => $googleSub,
                'password' => Hash::make(Str::random(32)),
                'role' => 'user',
                'status' => 'active',
                'email_verified_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Login dengan Google berhasil.',
            'data' => $this->authenticatedData($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    private function issueOtp(string $email, ?string $ipAddress): string
    {
        $length = (int) config('otp.length');
        $ttlMinutes = (int) config('otp.ttl_minutes');

        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        EmailVerificationCode::query()
            ->where('email', $email)
            ->where('purpose', 'register')
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        EmailVerificationCode::create([
            'email' => $email,
            'code_hash' => Hash::make($code),
            'purpose' => 'register',
            'attempts' => 0,
            'expires_at' => now()->addMinutes($ttlMinutes),
            'ip_address' => $ipAddress,
        ]);

        return $code;
    }

    private function sendOtpMail(User $user, string $code): void
    {
        Mail::to($user->email)->send(new OtpCodeMail(
            $user->name,
            $code,
            (int) config('otp.ttl_minutes'),
        ));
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
