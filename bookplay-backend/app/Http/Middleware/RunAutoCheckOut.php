<?php

namespace App\Http\Middleware;

use App\Services\AutoCheckOut;
use App\Support\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menutup sesi yang waktunya sudah habis pada setiap request (web & API),
 * tanpa harus menunggu admin membuka halaman Check-in/Tiket atau scheduler.
 * Dibatasi sekali per 10 detik agar tidak menambah beban query.
 */
class RunAutoCheckOut
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            if (Cache::add('playbook:auto-checkout', 1, now()->addSeconds(10))) {
                app(AutoCheckOut::class)->run(app(BranchContext::class));
            }
        } catch (\Throwable $e) {
            Log::warning('Auto check-out middleware skipped: '.$e->getMessage());
        }

        return $next($request);
    }
}
