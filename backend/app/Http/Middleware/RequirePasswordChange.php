<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $allowed = in_array($request->route()?->getName(), ['api.me', 'api.logout', 'api.password.change'], true);
        if ($user && $user->MustChangePassword && !$allowed) {
            return response()->json(['message' => 'Change your password before continuing.', 'must_change_password' => true], 403);
        }

        return $next($request);
    }
}
