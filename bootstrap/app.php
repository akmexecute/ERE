<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureIdentityVerified;
use App\Http\Middleware\EnsureStaffPasswordChanged;
use App\Http\Middleware\EnsureStatefulApiCsrf;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            EnsureStatefulApiCsrf::class,
        ]);
        $middleware->web(append: [
            SetLocaleMiddleware::class,
            EnsureUserIsActive::class,
            EnsureStaffPasswordChanged::class,
        ]);
        $middleware->alias([
            'identity.verified' => EnsureIdentityVerified::class,
            'role' => EnsureUserHasRole::class,
            'permission' => EnsureUserHasPermission::class,
            'staff.password.changed' => EnsureStaffPasswordChanged::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'auth/otp/*',
            'calculators/*',
            'valuation/calculate',
            'ai/listing-copy/generate',
            'recommendations/signal',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
