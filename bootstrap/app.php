<?php

use App\Http\Middleware\EnsureBusinessIsSubscribed;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        // Believe X-Forwarded-* headers (https, the public host, the visitor's IP) only
        // from a proxy on this machine, such as an ngrok tunnel to Herd. Without this,
        // signed links like email verification fail behind the tunnel. In production,
        // add the load balancer's addresses here (see "Before going live" in GUIDE.md).
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        $middleware->alias([
            'subscribed' => EnsureBusinessIsSubscribed::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
