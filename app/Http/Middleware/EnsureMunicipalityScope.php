<?php

namespace App\Http\Middleware;

use App\Models\Municipality;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMunicipalityScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Unauthenticated or inactive account.');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if (! $user->municipality_id) {
            abort(403, 'User is not assigned to any municipality.');
        }

        $routeMunicipality = $request->route('municipality');
        if ($routeMunicipality instanceof Municipality && (int) $routeMunicipality->id !== (int) $user->municipality_id) {
            abort(403, 'Cross-municipality access is prohibited.');
        }

        if (is_numeric($routeMunicipality) && (int) $routeMunicipality !== (int) $user->municipality_id) {
            abort(403, 'Cross-municipality access is prohibited.');
        }

        foreach ($request->route()?->parameters() ?? [] as $param) {
            if ($param instanceof Model && isset($param->municipality_id) && (int) $param->municipality_id !== (int) $user->municipality_id) {
                abort(403, 'Cross-municipality resource access is prohibited.');
            }
        }

        return $next($request);
    }
}
