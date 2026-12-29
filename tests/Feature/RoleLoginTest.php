<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class RoleLoginTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = ['student', 'organizer', 'admin'];

    private function login(User $user, string $page, array $extra = [])
    {
        return $this->post("/{$page}/login", ['email' => $user->email, 'password' => 'password'] + $extra);
    }

    public function test_there_is_no_shared_login_page(): void
    {
        $this->get('/login')->assertNotFound();
        $this->post('/login')->assertNotFound();

        foreach (self::ROLES as $role) {
            $page = $this->get("/{$role}/login")->assertOk();
            foreach (array_diff(self::ROLES, [$role]) as $other) {
                $page->assertDontSee("/{$other}/login", false);
            }
        }
    }

    public function test_each_route_shows_its_own_page(): void
    {
        $headings = ['student' => 'Student Login', 'organizer' => 'Organizer Login', 'admin' => 'Administrator Login'];
        foreach ($headings as $role => $heading) {
            $this->get("/{$role}/login")->assertOk()->assertViewIs("auth.{$role}-login")
                ->assertSee($heading)->assertSee('action="' . url("/{$role}/login") . '"', false);
        }
    }

    public function test_each_role_can_log_in_through_its_own_page_and_log_out(): void
    {
        foreach (self::ROLES as $role) {
            $user = User::factory()->{$role}()->create();
            $this->get("/{$role}/login");
            $before = session()->getId();

            $this->login($user, $role)->assertRedirect("/{$role}/dashboard");
            $this->assertNotSame($before, session()->getId());
            $this->assertAuthenticatedAs($user, $role);
            $this->get("/{$role}/dashboard")->assertOk();

            $this->post("/{$role}/logout")->assertRedirect("/{$role}/login");
            $this->assertGuest($role);
        }
    }

    public function test_every_wrong_page_is_rejected_with_a_message(): void
    {
        foreach (self::ROLES as $role) {
            foreach (array_diff(self::ROLES, [$role]) as $page) {
                $user = User::factory()->{$role}()->create();

                // Previous URL is a different page: errors must still return to the submitted one.
                $this->from('/events')->login($user, $page, ['remember' => '1'])
                    ->assertRedirect("/{$page}/login")
                    ->assertSessionHasErrors('email')
                    ->assertCookieMissing(Auth::guard($page)->getRecallerName());
                $this->assertGuest($page);

                $this->get("/{$page}/login")->assertSee('does not have ' . ucfirst($page) . ' access')
                    ->assertDontSee('Please fix the');
            }
        }
    }

    public function test_a_posted_role_cannot_override_the_route(): void
    {
        $student = User::factory()->student()->create();

        foreach (['student', 'superuser', ['admin']] as $forged) {
            $this->login($student, 'admin', ['role' => $forged])->assertSessionHasErrors('email');
            $this->assertGuest('admin');
        }
    }

    public function test_email_and_password_are_validated(): void
    {
        foreach (self::ROLES as $role) {
            $this->post("/{$role}/login", ['email' => 'not-an-email'])
                ->assertRedirect("/{$role}/login")->assertSessionHasErrors(['email', 'password']);
        }
    }

    public function test_wrong_password_does_not_reveal_the_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/student/login', ['email' => $admin->email, 'password' => 'nope'])
            ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    }

    public function test_remember_me_sets_the_cookie_only_when_ticked(): void
    {
        foreach (self::ROLES as $role) {
            $user = User::factory()->{$role}()->create();
            $cookie = Auth::guard($role)->getRecallerName();

            $this->login($user, $role)->assertCookieMissing($cookie);
            $this->post("/{$role}/logout");
            $this->login($user, $role, ['remember' => '1'])->assertCookie($cookie);
            $this->post("/{$role}/logout");
        }
    }
}
