<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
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

        return redirect()->route("{$role}.dashboard")
            ->with('success', 'Welcome back, ' . Auth::guard($role)->user()->name . '!');
    }

    /** Logs out only the role whose area the request came from. */
    public function destroy(Request $request): RedirectResponse
    {
        $role = $request->user()->role->value;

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
