<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** Three roles signed in at once, using real logins (no actingAs). */
class MultiRoleSessionTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = ['student', 'organizer', 'admin'];

    /** Forget cached users, so the next request has to read them from the session again. */
    private function visit(string $url)
    {
        Auth::forgetGuards();

        return $this->get($url);
    }

    private function signInAll(): array
    {
        $users = [];
        foreach (self::ROLES as $role) {
            $users[$role] = User::factory()->{$role}()->create();
            Auth::forgetGuards();
            $this->post("/{$role}/login", ['email' => $users[$role]->email, 'password' => 'password'])
                ->assertRedirect("/{$role}/dashboard");
        }

        return $users;
    }

    public function test_all_three_stay_signed_in_and_links_stay_in_their_area(): void
    {
        $users = $this->signInAll();

        foreach ([1, 2] as $refresh) {
            foreach ($users as $role => $user) {
                $page = $this->visit("/{$role}/dashboard")->assertOk()->assertSee($user->email)
                    ->assertSee(url("/{$role}/events"), false)->assertSee(url("/{$role}/logout"), false);
                foreach (array_diff(self::ROLES, [$role]) as $other) {
                    $page->assertDontSee($users[$other]->email)->assertDontSee(url("/{$other}") . '/', false);
                }
                $this->visit("/{$role}/events")->assertOk()->assertSee($user->email);
                $this->visit("/{$role}/login")->assertRedirect("/{$role}/dashboard");
            }
        }
    }

    public function test_logging_out_one_role_keeps_the_others(): void
    {
        foreach (self::ROLES as $leaving) {
            $this->flushSession();
            Auth::forgetGuards();
            $this->signInAll();
            $token = session()->token();

            Auth::forgetGuards();
            $this->post("/{$leaving}/logout")->assertRedirect("/{$leaving}/login");

            $this->assertSame($token, session()->token()); // other tabs' forms stay valid
            $this->visit("/{$leaving}/dashboard")->assertRedirect("/{$leaving}/login");
            foreach (array_diff(self::ROLES, [$leaving]) as $role) {
                $this->visit("/{$role}/dashboard")->assertOk();
            }
        }
    }

    public function test_one_role_cannot_open_another_roles_area(): void
    {
        $student = User::factory()->student()->create();
        $this->post('/student/login', ['email' => $student->email, 'password' => 'password']);

        $this->visit('/admin/dashboard')->assertRedirect('/admin/login');
        $this->visit('/organizer/analytics')->assertRedirect('/organizer/login');
        $this->visit('/student/users')->assertForbidden();
    }

    public function test_a_role_change_ends_that_login(): void
    {
        $users = $this->signInAll();
        $users['organizer']->forceFill(['role' => 'student'])->save();

        $this->visit('/organizer/dashboard')->assertRedirect('/organizer/login');
        $this->visit('/admin/dashboard')->assertOk();
    }

    public function test_emailed_links_point_to_the_recipients_area(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = \App\Models\CulturalEvent::factory()->approved()->create(['organizer_id' => $organizer->id]);
        $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard');

        $mail = (new \App\Notifications\EventReviewed($event))->toMail($organizer);
        $this->assertStringContainsString('/organizer/events/', $mail->actionUrl);
    }
}
