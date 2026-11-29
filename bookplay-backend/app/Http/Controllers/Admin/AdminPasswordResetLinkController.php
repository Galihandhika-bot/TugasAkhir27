<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AdminPasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(
            ['email' => ['required', 'email']],
            ['email.required' => 'Masukkan email akun admin.', 'email.email' => 'Format email tidak valid.']
        );

        $email = mb_strtolower((string) $request->string('email'));
        $key = 'admin-password-reset|'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withInput()->withErrors([
                'email' => 'Terlalu banyak permintaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        RateLimiter::hit($key, 60);

        // Only active admins receive a link, but the answer is always the same so the
        // form never reveals which addresses exist.
        $admin = User::query()
            ->where('email', $email)
            ->where('role', 'admin')
            ->where('status', 'active')
            ->first();

        if ($admin !== null) {
            $admin->sendPasswordResetNotification(Password::broker()->createToken($admin));
        }

        return back()->with('success', 'Jika email tersebut terdaftar sebagai admin aktif, tautan reset sudah dikirim.');
    }
}
