<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * The first part of the URL (student, organizer, admin or browse) decides who the request belongs to.
 * AuthenticatesRequests makes Laravel run this before route model binding, like "auth".
 */
class SetPortal implements AuthenticatesRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $portal = $request->route('portal');

        if ($portal !== 'browse') {
            $guard = Auth::guard($portal);

            if (! $guard->check()) {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Unauthenticated.'], 401)
                    : redirect()->route("{$portal}.login");
            }

            // An admin may have changed this account's role since it signed in.
            if (! $guard->user()->hasRole($portal)) {
                $guard->logout();

                return redirect()->route("{$portal}.login")
                    ->withErrors(['email' => 'Your role has changed. Please log in again.']);
            }
        }

        // auth(), $request->user(), policies and Blade now all see this portal's user.
        Auth::shouldUse($portal === 'browse' ? 'web' : $portal);

        // Every route() call made on this page stays inside the same portal.
        URL::defaults(['portal' => $portal]);
        $request->route()->forgetParameter('portal'); // controllers don't need it

        return $next($request);
    }
}
