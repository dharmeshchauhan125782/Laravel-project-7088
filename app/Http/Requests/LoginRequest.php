<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** The URL decides the role. This overwrites any "role" value sent in the request body. */
    protected function prepareForValidation(): void
    {
        $this->merge(['role' => $this->route('role')]);
    }

    /** Errors always return to the login page that was submitted, even with several tabs open. */
    protected function getRedirectUrl(): string
    {
        return $this->loginUrl();
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            // The login page that was used. It only narrows who may sign in; it never grants a role.
            'role' => ['required', 'string', Rule::in(Role::values())],
        ];
    }

    /** Brute-force protection: 5 failed attempts per email+IP, then a 1 minute lockout. */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $page = Role::from($this->validated('role'));
        $wrongRole = false;

        // The callback runs only after the password is verified, and before anyone is logged in,
        // so a wrong-page attempt never creates a session or a remember-me cookie.
        $signedIn = Auth::guard($page->value)->attemptWhen($this->only('email', 'password'), function (User $user) use ($page, &$wrongRole) {
            $wrongRole = ! $user->hasRole($page);

            return ! $wrongRole;
        }, $this->boolean('remember'));

        if (! $signedIn) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => $wrongRole
                    ? "This account does not have {$page->label()} access. Please use the login page that matches your role."
                    : 'These credentials do not match our records.',
            ])->redirectTo($this->loginUrl());
        }

        RateLimiter::clear($this->throttleKey());
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));
        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
        ])->redirectTo($this->loginUrl());
    }

    private function loginUrl(): string
    {
        return route($this->route('role') . '.login');
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')) . '|' . $this->ip());
    }
}
