<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureCurrentSession;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\ProtectEmployeeDeletes;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Env;

// putenv() is process-wide and can leak or disappear between concurrent
// requests under threaded SAPIs such as Apache WinNT. On ZTS builds Laravel
// still loads .env through the request-local $_ENV and $_SERVER adapters.
if (PHP_ZTS && PHP_SAPI === 'apache2handler') {
    Env::disablePutenv();
}

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->append(SetLocale::class);
        $middleware->alias([
            'role' => EnsureRole::class,
            'permission' => EnsurePermission::class,
            'current.session' => EnsureCurrentSession::class,
            'protect.employee.deletes' => ProtectEmployeeDeletes::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Domain exceptions are rendered by Laravel's default handler.
    })
    ->create();

$publicPathCandidates = array_filter([
    $_ENV['APP_PUBLIC_PATH'] ?? $_SERVER['APP_PUBLIC_PATH'] ?? getenv('APP_PUBLIC_PATH') ?: null,
    dirname(__DIR__).'/public',
    $_SERVER['DOCUMENT_ROOT'] ?? null,
], fn ($path) => is_string($path) && $path !== '');

foreach ($publicPathCandidates as $publicPathCandidate) {
    $publicPath = realpath($publicPathCandidate);
    if ($publicPath && is_dir($publicPath)) {
        $app->usePublicPath($publicPath);
        break;
    }
}

return $app;
