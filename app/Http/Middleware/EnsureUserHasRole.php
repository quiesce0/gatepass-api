<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restrict a route to users whose role code is in the given list.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user()?->loadMissing("role");

        if ($user === null || !in_array($user->role->code, $roles, true)) {
            return response()->json(["message" => "Forbidden."], 403);
        }

        return $next($request);
    }
}
