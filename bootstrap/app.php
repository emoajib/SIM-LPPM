<?php

use App\Http\Middleware\ActiveRoleMiddleware;
use App\Http\Middleware\EnsureLetterModuleActive;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\InstallerMiddleware;
use App\Http\Middleware\RecordActivity;
use App\Http\Middleware\SecurityHeaders;
use App\Services\ErrorSignatureRecorder;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // F6: origin is reached directly (Dominesia), so forwarded headers
        // are not trusted unless an operator explicitly lists proxy IPs
        // (e.g. Cloudflare ranges) in TRUSTED_PROXIES.
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', ''))
        )));
        $middleware->trustProxies(at: $trustedProxies);

        // ValidatePathEncoding intentionally restored (F9).
        $middleware->remove(InvokeDeferredCallbacks::class);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'verified' => EnsureEmailIsVerified::class,
            'active.role' => ActiveRoleMiddleware::class,
            'letter.active' => EnsureLetterModuleActive::class,
        ]);

        $middleware->appendToGroup('web', [
            ActiveRoleMiddleware::class,
            RecordActivity::class,
            EnsurePasswordChanged::class,
            SecurityHeaders::class,
        ]);

        $middleware->prepend(InstallerMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // W4-H2.2: agregasi kelas error ke error_signatures (dedupe per fingerprint).
        // Recorder menelan semua kegagalan agar observability tidak menggagalkan request.
        $exceptions->report(function (Throwable $e) {
            app(ErrorSignatureRecorder::class)->record($e);
        });

        $exceptions->renderable(function (Throwable $e, Request $request) {
            // Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager
            if ($e instanceof HttpException && $e->getStatusCode() === 405) {
                Log::warning('405 Method Not Allowed Triggered', [
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'user_id' => auth()->id(),
                    'active_role' => session('active_role'),
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'message' => $e->getMessage(),
                ]);
            }

            if ($e instanceof HttpException && $e->getStatusCode() === 403) {
                Log::error('403 Forbidden Triggered', [
                    'url' => $request->fullUrl(),
                    'user_id' => auth()->id(),
                    'active_role' => session('active_role'),
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => collect($e->getTrace())->take(10)->toArray(),
                ]);
            }
        });
    })->create();
