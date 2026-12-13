<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust Render's reverse proxy for HTTPS detection
        $middleware->trustProxies(at: '*');
        $middleware->redirectUsersTo('/profile');
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\SecureSession::class]);
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'recent' => \App\Http\Middleware\RecentAuth::class,
            'verified.maybe' => \App\Http\Middleware\VerifiedIfRequired::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // JSON for API calls; everything else goes to the sign-in page.
        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }

            return redirect()->guest(route($request->is('admin', 'admin/*') ? 'admin.login' : 'login'));
        });
    })->create();
