<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user('api');

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if (! in_array($user->role->value, $roles, true)) {
            abort(403, 'Forbidden.');
        }

        return $next($request);
    }
}
