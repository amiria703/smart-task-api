<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Forces the Accept header to application/json for all API requests.
 *
 * Without this, Laravel returns HTML error pages (e.g. 401, 422, 500)
 * which break API clients expecting JSON. Registering this as the first
 * API middleware guarantees consistent JSON error responses.
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
