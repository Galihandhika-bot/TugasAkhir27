<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->isAdmin()) {
            return $this->deny($request);
        }

        // Token API harus membawa ability `admin`. Token setengah jadi dari langkah
        // 2FA (`two-factor:pending`) dan token pelanggan (ability `*` atau tanpa
        // ability) tidak boleh membuka endpoint admin.
        if ($request->is('api/*')) {
            $token = $user->currentAccessToken();

            if ($token !== null) {
                $abilities = (array) $token->abilities;

                if (! in_array('admin', $abilities, true)
                    || in_array('two-factor:pending', $abilities, true)) {
                    return $this->deny($request);
                }
            }
        }

        return $next($request);
    }

    private function deny(Request $request): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->view('errors.403', status: 403);
    }
}
