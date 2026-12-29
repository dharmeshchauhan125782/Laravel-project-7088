<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('role:admin,organizer') */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(Authenticate::loginUrl($request));
        }

        abort_unless($user->hasRole(...$roles), 403, 'Your account does not have access to this page.');

        return $next($request);
    }
}
