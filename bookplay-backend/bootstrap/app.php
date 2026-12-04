<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'branch.scope' => \App\Http\Middleware\SetActiveBranch::class,
            'api.branch.scope' => \App\Http\Middleware\SetApiActiveBranch::class,
            'admin.2fa' => \App\Http\Middleware\EnsureTwoFactorIsEnrolled::class,
        ]);
        // Pesan validasi API selalu Bahasa Indonesia.
        $middleware->appendToGroup('api', \App\Http\Middleware\SetApiLocale::class);

        // Sesi yang jam mainnya habis langsung ditutup pada request berikutnya.
        $middleware->appendToGroup('web', \App\Http\Middleware\RunAutoCheckOut::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\RunAutoCheckOut::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->create();
