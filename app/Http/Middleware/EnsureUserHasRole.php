<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->user()?->role;

        if ($role === null || ! $role->is_active) {
            abort(403);
        }

        if (! \in_array($role->slug, $roles, true)) {
            abort(403);
        }

        if ($role->slug === 'agent' && $request->user()?->agent?->status !== 'active') {
            abort(403);
        }

        return $next($request);
    }
}
