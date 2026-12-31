<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /** Public sign-up always creates a STUDENT. Organizer/admin roles are granted by an admin only. */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->role = Role::Student;
        $user->save();

        Auth::guard('student')->login($user); // also changes the session ID
        ActivityLogger::log('user.registered', 'users', "Student account registered: {$user->name}.", $user, $user);

        return redirect()->route('student.dashboard')->with('success', 'Account created. You can now register for events.');
    }
}
