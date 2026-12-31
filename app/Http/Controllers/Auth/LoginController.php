<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(Request $request): View
    {
        $role = Role::from($request->route('role'));

        return view("auth.{$role->value}-login");
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $role = $request->route('role');

        // The guard changes the session ID on login (prevents session fixation). The CSRF token is
        // deliberately kept, so forms already open in the other roles' tabs keep working.
        $request->authenticate();
        $request->session()->forget('url.intended');

        $user = Auth::guard($role)->user();
        ActivityLogger::log('auth.login', 'auth', "Logged in via {$role} portal.", $user, $user);

        return redirect()->route("{$role}.dashboard")
            ->with('success', 'Welcome back, ' . $user->name . '!');
    }

    /** Logs out only the role whose area the request came from. */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $role = $user->role->value;

        ActivityLogger::log('auth.logout', 'auth', "Logged out from {$role} portal.", $user, $user);

        Auth::guard($role)->logout();

        $othersSignedIn = collect(Role::values())->contains(fn (string $guard) => Auth::guard($guard)->check());

        if ($othersSignedIn) {
            $request->session()->migrate(true); // new ID, other logins kept
        } else {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route("{$role}.login")->with('success', 'You have been logged out.');
    }
}
