<?php

use App\Http\Middleware\AuthenticateApiKey;
use App\Http\Middleware\CachePublicPage;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Public site: stateless Blade pages, no session/CSRF/Inertia.
            Route::middleware('public')->group(base_path('routes/blog.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // nanybot.com is served through Cloudflare: forwarded headers (visitor IP, https) are believed only when the
        // TCP peer is a Cloudflare address, never from anyone else. The list is read from the file directly because
        // the config repository is not loaded yet here (config/cloudflare.php).
        $middleware->trustProxies(
            at: (require __DIR__.'/../config/cloudflare.php')['proxies'],
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Public pages carry no cookies, so they can be cached as static files.
        $middleware->group('public', [
            SubstituteBindings::class,
            CachePublicPage::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'api.key' => AuthenticateApiKey::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
