<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Com senha provisória (definida pelo administrador), a pessoa só usa o sistema depois de trocá-la. */
class EnsurePasswordChanged
{
    private const ALLOWED_ROUTES = ['settings', 'settings.password', 'settings.theme', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password && ! $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Troque sua senha provisória para continuar.'], 403)
                : redirect()->route('settings');
        }

        return $next($request);
    }
}
