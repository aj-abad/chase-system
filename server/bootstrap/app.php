<?php

use App\Http\Middleware\EnsurePermission;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Foundation\Application as ApplicationContract;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        // CSRF verification is disabled for every route. This covers both the
        // `web` group and Sanctum's stateful API check, which share this
        // middleware class.
        $middleware->validateCsrfTokens(except: ['*']);
        $middleware->alias([
            'permission' => EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('print/*')) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
        });
    })->create();

if (is_file(__DIR__.'/.chase-package')) {
    $dataPath = dirname(__DIR__, 4);
    $app->useStoragePath($dataPath.'/storage');
    $app->instance(LoadEnvironmentVariables::class, new class extends LoadEnvironmentVariables
    {
        /** The Windows launcher supplies the runtime settings through the process environment. */
        public function bootstrap(ApplicationContract $app): void
        {
        }
    });
}

return $app;
