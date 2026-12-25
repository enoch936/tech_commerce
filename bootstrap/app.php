<?php

use App\Exceptions\ImageProcessingUnavailableException;
use App\Exceptions\InvalidUploadException;
use App\Http\Middleware\EnsureAdminTwoFactor;
use App\Http\Middleware\EnsureIntegrationToken;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSessionActive;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Console\Scheduling\Schedule;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

return Application::configure(basePath: dirname(__DIR__))
    ->withCommands([
        \App\Console\Commands\MigrateMediaToCloudinary::class,
    ])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        then: function (): void {
            \Illuminate\Support\Facades\Route::get('/up', \App\Http\Controllers\HealthController::class);
        }
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->job(new \App\Jobs\ReleaseExpiredCarts)->everyTenMinutes();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->statefulApi();
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            EnsureSessionActive::class,
            SetLocale::class,
        ]);
        $middleware->alias([
            'role' => EnsureRole::class,
            'admin.2fa' => EnsureAdminTwoFactor::class,
            'abilities' => CheckAbilities::class,
            'integration.token' => EnsureIntegrationToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (ImageProcessingUnavailableException $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'error' => $exception->errorCode(),
                ], $exception->status());
            }

            return back()->with('error', $exception->getMessage())->withInput();
        });

        $exceptions->render(function (InvalidUploadException $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'error' => $exception->errorCode(),
                ], $exception->status());
            }

            return back()->with('error', $exception->getMessage())->withInput();
        });
    })
    ->create();
