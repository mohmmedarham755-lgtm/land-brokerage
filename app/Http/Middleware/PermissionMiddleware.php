<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * The permissions that are required to access the given route.
     *
     * @var array|string
     */
    protected $permissions;

    /**
     * Create a new middleware instance.
     *
     * @param  mixed  $permissions
     */
    public function __construct($permissions)
    {
        $this->permissions = (array) $permissions;
    }

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // If user is not authenticated, redirect to login
        if (! Auth::check()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated'], 401)
                : redirect()->route('login', ['locale' => app()->getLocale()]);
        }

        // Normalize $this->permissions to an array
        $permissions = (array) $this->permissions;

        // Check if user has ALL of the required permissions
        $hasAllRequiredPermissions = Auth::user()->hasAnyPermission($permissions);

        if (! $hasAllRequiredPermissions) {
            // Abort with 403 for unauthorized access
            abort(403, 'Unauthorized.');
        }

        return $next($request);
    }
}
