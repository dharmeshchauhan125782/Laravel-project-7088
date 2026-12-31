<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\CulturalEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_protected_pages(): void
    {
        $pages = [
            '/student/dashboard' => 'student', '/student/my-registrations' => 'student',
            '/organizer/events/create' => 'organizer', '/organizer/analytics' => 'organizer', '/organizer/attendance/scan' => 'organizer',
            '/organizer/approvals' => 'organizer', '/admin/users' => 'admin',
        ];
        foreach ($pages as $url => $role) {
            $this->get($url)->assertRedirect("/{$role}/login");
        }
    }

    public function test_guests_can_browse_published_events_only(): void
    {
        $pub = CulturalEvent::factory()->approved()->create(['event_name' => 'Public Fest']);
        $hidden = CulturalEvent::factory()->pending()->create(['event_name' => 'Secret Fest']);

        $this->get('/browse/events')->assertOk()->assertSee('Public Fest')->assertDontSee('Secret Fest');
        $this->get("/browse/events/{$pub->id}")->assertOk();
        $this->get("/browse/events/{$hidden->id}")->assertNotFound();
    }

    public function test_login_works_and_wrong_password_fails(): void
    {
        $user = User::factory()->create(['email' => 'a@b.com']);

        $this->post('/student/login', ['email' => 'a@b.com', 'password' => 'wrong', 'role' => 'student'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/student/login', ['email' => 'a@b.com', 'password' => 'password', 'role' => 'student'])->assertRedirect('/student/dashboard');
        $this->assertAuthenticatedAs($user, 'student');
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'a@b.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/student/login', ['email' => 'a@b.com', 'password' => 'bad', 'role' => 'student']);
        }
        $this->post('/student/login', ['email' => 'a@b.com', 'password' => 'password', 'role' => 'student'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_public_registration_always_creates_a_student_even_if_role_is_posted(): void
    {
        $this->post('/register', [
            'name' => 'Eve', 'email' => 'eve@example.com', 'role' => 'admin',
            'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertRedirect('/student/dashboard');

        $this->assertSame(Role::Student, User::where('email', 'eve@example.com')->first()->role);
    }

    public function test_weak_passwords_are_rejected(): void
    {
        $this->post('/register', ['name' => 'E', 'email' => 'e@e.com', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/student/logout')->assertRedirect('/student/login');
        $this->assertGuest();
    }

    public function test_students_cannot_access_staff_or_admin_pages(): void
    {
        $student = User::factory()->student()->create();
        foreach (['/student/events/create', '/student/analytics', '/student/attendance/scan', '/student/approvals', '/student/users'] as $url) {
            $this->actingAs($student)->get($url)->assertForbidden();
        }
    }

    public function test_organizers_cannot_access_admin_pages(): void
    {
        $org = User::factory()->organizer()->create();
        $this->actingAs($org)->get('/organizer/approvals')->assertOk();
        $this->actingAs($org)->get('/organizer/users')->assertForbidden();
        $this->actingAs($org)->get('/organizer/analytics')->assertOk();
    }

    public function test_admin_can_change_roles_but_not_their_own(): void
    {
        $admin = User::factory()->admin()->create();
        $u = User::factory()->student()->create();

        $this->actingAs($admin)->patch("/admin/users/{$u->id}", ['role' => 'organizer'])->assertSessionHas('success');
        $this->assertSame(Role::Organizer, $u->fresh()->role);

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}", ['role' => 'student'])->assertSessionHas('error');
        $this->assertSame(Role::Admin, $admin->fresh()->role);

        $this->actingAs($admin)->patch("/admin/users/{$u->id}", ['role' => 'superuser'])->assertSessionHasErrors('role');
    }

    public function test_non_admin_cannot_change_roles(): void
    {
        $org = User::factory()->organizer()->create();
        $u = User::factory()->student()->create();
        $this->actingAs($org)->patch("/organizer/users/{$u->id}", ['role' => 'admin'])->assertForbidden();
        $this->assertSame(Role::Student, $u->fresh()->role);
    }

    public function test_security_headers_are_present(): void
    {
        $this->get('/student/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
