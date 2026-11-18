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
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Please sign in to access the portal.');
        }

        $user = Auth::user();
        if (!empty($roles) && !in_array($user->Role, $roles, true)) {
            return redirect()->route('dashboard')->with('error', 'Access denied. You do not have permission to view that resource.');
        }

        return $next($request);
    }
}
