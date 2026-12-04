<?php

use App\Http\Middleware\{EnsureUserIsActive, ForceJsonResponse, HandleInertiaRequests, SanitizeInput, SecurityHeaders};
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\{PermissionMiddleware, RoleMiddleware, RoleOrPermissionMiddleware};

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Modul 5: alias middleware Spatie (role:admin|staff, permission:...)
        $middleware->alias([
            'role'               => RoleMiddleware::class,
            'permission'         => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'active'             => EnsureUserIsActive::class,
        ]);

        // Modul 7: SPA (Inertia) memanggil /api/v1 dengan cookie sesi (Sanctum stateful)
        $middleware->statefulApi();

        // Modul 4: semua request API diperlakukan sebagai JSON
        $middleware->prependToGroup('api', ForceJsonResponse::class);

        // Modul 7: middleware Inertia di grup web; Modul 6: header keamanan + sanitasi input
        $middleware->web(append: [HandleInertiaRequests::class, SecurityHeaders::class, SanitizeInput::class]);
        $middleware->api(append: [SecurityHeaders::class, SanitizeInput::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/*') || $request->expectsJson());
    })->create();
