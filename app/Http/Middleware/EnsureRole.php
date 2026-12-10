<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Account is inactive or unauthenticated.');
        }

        if ($user->isSuperAdmin() || $user->hasAnyRole($roles)) {
            return $next($request);
        }

        abort(403, 'You do not have the required role to access this resource.');
    }
}
