<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * BC-20: users provisioned with a temporary/imported password must
 * replace it before using the application. Self-service password
 * change endpoints (classic page, Livewire update, modern API)
 * remain reachable so the user can comply.
 */
class EnsurePasswordChanged
{
    /**
     * @var list<string>
     */
    private array $allowedPaths = [
        'settings/password',
        'logout',
        'livewire/update',
        'api/settings/password',
        'two-factor-challenge',
        'forgot-password',
        'reset-password',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            $path = $request->path();

            $allowed = collect($this->allowedPaths)->contains(
                fn (string $allowed) => $path === $allowed || str_starts_with($path, $allowed.'/')
            );

            if (! $allowed) {
                return redirect()->route('settings.password')
                    ->with('warning', 'Anda harus mengganti kata sandi sementara sebelum melanjutkan.');
            }
        }

        return $next($request);
    }
}
