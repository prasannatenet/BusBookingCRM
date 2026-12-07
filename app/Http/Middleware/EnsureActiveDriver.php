<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveDriver
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $driver = $user?->driver;

        if ($user?->role?->slug !== 'driver' || ! $user->role->is_active) {
            abort(403);
        }
        if ($driver === null || $driver->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('driver.login')->withErrors(['email' => 'Driver access is currently inactive.']);
        }

        return $next($request);
    }
}
