<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Semua respons API memakai Bahasa Indonesia, termasuk pesan validasi bawaan
 * framework, supaya aplikasi tidak pernah menampilkan pesan berbahasa Inggris.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('id');

        return $next($request);
    }
}
