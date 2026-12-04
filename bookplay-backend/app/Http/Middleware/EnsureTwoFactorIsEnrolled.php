<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Administrator (super admin maupun admin cabang) wajib mengaktifkan Google Authenticator.
 *
 * Middleware ini menjadi jaring pengaman untuk sesi yang sudah berjalan sebelum 2FA
 * diwajibkan: selama belum ada TOTP terkonfirmasi, semua halaman admin dialihkan ke
 * halaman aktivasi. Tidak ada jalur yang bisa melewati kewajiban 2FA.
 */
class EnsureTwoFactorIsEnrolled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->requiresTwoFactor()) {
            return $next($request);
        }

        if ($user->hasTwoFactorEnabled()) {
            return $next($request);
        }

        // API mobile tidak bisa dialihkan ke halaman Blade: balas 403 JSON.
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Aktifkan Google Authenticator dulu untuk melanjutkan.',
                'error' => 'two_factor_enrollment_required',
            ], 403);
        }

        // Halaman aktivasi & kode pemulihan tetap boleh diakses agar bisa menyelesaikan enrollment.
        if ($request->routeIs('admin.two-factor.setup', 'admin.two-factor.confirm', 'admin.two-factor.recovery-codes', 'admin.two-factor.recovery-codes.done', 'admin.logout')) {
            return $next($request);
        }

        return redirect()->route('admin.two-factor.setup')
            ->with('status', 'Aktifkan Google Authenticator dulu untuk melanjutkan.');
    }
}
