<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CulturalEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_activity_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $org = User::factory()->organizer()->create();
        $student = User::factory()->student()->create();

        $this->get('/admin/activity-logs')->assertRedirect('/admin/login');
        $this->actingAs($student)->get('/student/activity-logs')->assertForbidden();
        $this->actingAs($org)->get('/organizer/activity-logs')->assertForbidden();
        $this->actingAs($admin)->get('/admin/activity-logs')->assertOk()->assertSee('Activity Logs');
    }

    public function test_important_actions_are_logged_with_user_and_role(): void
    {
        $student = User::factory()->student()->create(['email' => 'logstu@example.com', 'password' => 'password']);
        $org = User::factory()->organizer()->create();
        $event = CulturalEvent::factory()->approved()->ownedBy($org)->create(['event_name' => 'Logged Event']);

        // Login logged.
        $this->post('/student/login', ['email' => 'logstu@example.com', 'password' => 'password', 'role' => 'student']);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $student->id,
            'user_role' => 'student',
            'action' => 'auth.login',
            'module' => 'auth',
        ]);

        // Registration logged.
        $this->actingAs($student)->post("/student/events/{$event->id}/register");
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $student->id,
            'action' => 'registration.created',
            'module' => 'registrations',
        ]);

        // No password leaked in descriptions.
        $all = ActivityLog::pluck('description')->implode(' ');
        $this->assertStringNotContainsString('password', strtolower($all));
    }

    public function test_filters_and_csv_export_work_for_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $org = User::factory()->organizer()->create();

        ActivityLog::create([
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'user_role' => 'admin',
            'action' => 'certificate.revoked',
            'module' => 'certificates',
            'description' => 'Revoked cert TEST-123',
        ]);
        ActivityLog::create([
            'user_id' => $org->id,
            'user_name' => $org->name,
            'user_role' => 'organizer',
            'action' => 'event.created',
            'module' => 'events',
            'description' => 'Created event Demo Night',
        ]);

        $this->actingAs($admin)->get('/admin/activity-logs?role=admin&module=certificates')
            ->assertOk()
            ->assertSee('Revoked cert TEST-123')
            ->assertDontSee('Created event Demo Night');

        $csv = $this->actingAs($admin)->get('/admin/activity-logs/export?role=organizer')->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('Created event Demo Night', $csv->streamedContent());
        $this->assertStringNotContainsString('Revoked cert TEST-123', $csv->streamedContent());
    }
}
