<?php

use App\Http\Middleware\AdminConsoleAccessCheck;
use App\Http\Middleware\LogActivity;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\RolePermissionCheck;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin_console_access' => AdminConsoleAccessCheck::class,
            'role_permission_check' => RolePermissionCheck::class,
            'noindex' => NoIndex::class,
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
            LogActivity::class,
        ]);

        // Gumroad posts form-encoded pings without a CSRF token; they are authenticated separately.
        $middleware->validateCsrfTokens(except: ['webhooks/*']);

        $middleware->replace(\Illuminate\Http\Middleware\TrustProxies::class, TrustProxies::class);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('account', 'account/*')
            ? route('storefront.account.login')
            : route('login'));

        $middleware->redirectUsersTo(fn (Request $request) => $request->is('account', 'account/*')
            ? route('storefront.account.library')
            : route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

// Production releases keep persistent files outside the Git checkout.
if (is_link($storage = dirname(__DIR__) . '/.shared-storage')) {
    $app->useStoragePath(readlink($storage));
}

return $app;
