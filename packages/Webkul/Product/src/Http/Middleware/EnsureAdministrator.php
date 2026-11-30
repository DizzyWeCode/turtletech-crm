<?php

namespace Webkul\Product\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    /**
     * Only administrator accounts may republish the catalog.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ($user->role->permission_type ?? '') !== 'all') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return $next($request);
    }
}
