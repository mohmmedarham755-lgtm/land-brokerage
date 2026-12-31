<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // If user is not authenticated, redirect to login
        if (! Auth::check()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated'], 401)
                : redirect()->route('login', ['locale' => app()->getLocale()]);
        }

        // Check if user has any of the required roles
        $hasRequiredRole = Auth::user()->hasAnyRole($roles);

        if (! $hasRequiredRole) {
            // Abort with 403 for unauthorized access
            abort(403, 'Unauthorized.');
        }

        return $next($request);
    }
}
