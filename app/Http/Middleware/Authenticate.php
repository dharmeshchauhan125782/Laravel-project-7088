<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : self::loginUrl($request);
    }

    /** The URL's first part says which role's login page a signed-out visitor needs. */
    public static function loginUrl(Request $request): string
    {
        $role = Role::tryFrom((string) $request->segment(1)) ?? Role::Student;

        return route("{$role->value}.login");
    }
}
