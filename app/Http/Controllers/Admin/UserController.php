<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin-only user & role management (the only way to create organizers/admins). */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $term = addcslashes((string) $request->query('search'), '%_\\');
        $role = Role::tryFrom((string) $request->query('role'));

        $users = User::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->when($role, fn ($q) => $q->where('role', $role->value))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $counts = User::selectRaw('role, COUNT(*) AS c')->groupBy('role')->pluck('c', 'role');

        return view('admin.users.index', ['users' => $users, 'roles' => Role::cases(), 'counts' => $counts]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(Role::values())]]);

        // Prevents the last admin from locking everyone out.
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot change your own role. Ask another admin.');
        }

        $oldRole = $user->role?->label() ?? 'Unknown';
        $user->role = Role::from($data['role']);
        $user->save();

        ActivityLogger::log(
            'user.role_updated',
            'users',
            "Changed role for {$user->name} from {$oldRole} to {$user->role->label()}.",
            $user,
            $request->user()
        );

        return back()->with('success', "{$user->name} is now {$user->role->label()}.");
    }
}
