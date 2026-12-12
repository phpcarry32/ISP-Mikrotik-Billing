<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff with any of the given permissions, or a Super Admin. Never a reseller.
 */
class EnsureHasAccess
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        abort_if($request->user()?->reseller !== null, 403);
        abort_unless(hasAccess(['Super Admin'], $permissions), 403);

        return $next($request);
    }
}
