<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (! $user) {
            throw new AccessDeniedHttpException('Usuário não autenticado.');
        }

        $currentRole = $user->role instanceof UserRole ? $user->role->value : $user->role;

        if (! in_array($currentRole, $roles, true)) {
            throw new AccessDeniedHttpException('Você não tem permissão para acessar esta área.');
        }

        return $next($request);
    }
}
