<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\EventReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EventCrudAndApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return array_merge([
            'event_name' => 'Garba Night', 'category' => 'Dance', 'description' => 'Fun',
            'event_date' => now()->addDays(5)->format('Y-m-d'), 'start_time' => '18:00', 'end_time' => '21:00',
            'venue' => 'Ground', 'capacity' => 50, 'organizer_name' => 'Org', 'contact_email' => 'o@e.com',
            'contact_number' => '9876543210', 'status' => 'Upcoming',
        ], $over);
    }

    public function test_organizer_event_starts_pending_and_cannot_self_approve_via_mass_assignment(): void
    {
        $org = User::factory()->organizer()->create();

        $this->actingAs($org)->post('/organizer/events', $this->payload(['approval_status' => 'approved', 'organizer_id' => 999]))
            ->assertRedirect('/organizer/events');

        $e = CulturalEvent::firstOrFail();
        $this->assertSame(ApprovalStatus::Pending, $e->approval_status);
        $this->assertSame($org->id, $e->organizer_id);
    }

    public function test_admin_created_events_are_published_immediately(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/events', $this->payload());
        $this->assertSame(ApprovalStatus::Approved, CulturalEvent::firstOrFail()->approval_status);
    }

    public function test_validation_errors(): void
    {
        $org = User::factory()->organizer()->create();
        $this->actingAs($org)->post('/organizer/events', $this->payload(['event_name' => '', 'capacity' => 0, 'end_time' => '10:00', 'start_time' => '12:00', 'event_date' => '2020-01-01']))
            ->assertSessionHasErrors(['event_name', 'capacity', 'end_time', 'event_date']);
    }

    public function test_owner_approves_and_is_notified(): void
    {
        Notification::fake();
        $org = User::factory()->organizer()->create();
        $e = CulturalEvent::factory()->pending()->ownedBy($org)->create();

        $this->actingAs($org)->post("/organizer/events/{$e->id}/approve")->assertSessionHas('success');

        $e->refresh();
        $this->assertSame(ApprovalStatus::Approved, $e->approval_status);
        $this->assertSame($org->id, $e->reviewed_by);
        Notification::assertSentTo($org, EventReviewed::class);
    }

    public function test_reject_requires_a_reason_and_hides_event(): void
    {
        $org = User::factory()->organizer()->create();
        $e = CulturalEvent::factory()->pending()->ownedBy($org)->create();

        $this->actingAs($org)->post("/organizer/events/{$e->id}/reject", [])->assertSessionHasErrors('rejection_reason');
        $this->actingAs($org)->post("/organizer/events/{$e->id}/reject", ['rejection_reason' => 'Venue clash with exams'])->assertSessionHas('success');

        $e->refresh();
        $this->assertSame(ApprovalStatus::Rejected, $e->approval_status);
        $this->assertSame('Venue clash with exams', $e->rejection_reason);
        auth()->logout(); // actingAs() persists; check as a different, ordinary visitor
        $this->actingAs(User::factory()->student()->create())->get("/student/events/{$e->id}")->assertNotFound();
    }

    public function test_admin_can_review_any_event_while_students_and_other_organizers_cannot(): void
    {
        $owner = User::factory()->organizer()->create();
        $admin = User::factory()->admin()->create();
        $e = CulturalEvent::factory()->pending()->ownedBy($owner)->create(['event_name' => 'Private Draft']);

        foreach (['student', 'organizer'] as $role) {
            $user = User::factory()->{$role}()->create();
            $this->actingAs($user)->post("/{$role}/events/{$e->id}/approve")->assertForbidden();
            $this->actingAs($user)->post("/{$role}/events/{$e->id}/reject", ['rejection_reason' => 'nope nope'])->assertForbidden();
            auth()->logout();
        }
        $this->assertSame(ApprovalStatus::Pending, $e->fresh()->approval_status);

        $this->actingAs(User::factory()->organizer()->create())->get('/organizer/approvals')->assertOk()->assertDontSee('Private Draft');
        $this->actingAs($owner)->get('/organizer/approvals')->assertOk()->assertSee('Private Draft');
        $this->actingAs($admin)->get('/admin/approvals')->assertOk()->assertSee('Private Draft');
        $this->actingAs($admin)->post("/admin/events/{$e->id}/approve")->assertSessionHas('success');
        $this->assertSame(ApprovalStatus::Approved, $e->fresh()->approval_status);
        $this->actingAs($admin)->post("/admin/events/{$e->id}/reject", ['rejection_reason' => 'Needs poster update'])->assertSessionHas('success');
        $this->assertSame(ApprovalStatus::Rejected, $e->fresh()->approval_status);
    }

    public function test_organizer_edit_of_approved_event_goes_back_to_pending_only_for_material_changes(): void
    {
        $org = User::factory()->organizer()->create();
        $e = CulturalEvent::factory()->approved()->ownedBy($org)->create(['start_time' => '10:00', 'end_time' => '14:00', 'event_name' => 'Fest', 'venue' => 'Hall']);

        // Only capacity/contact changes -> stays approved
        $this->actingAs($org)->put("/organizer/events/{$e->id}", $this->payload([
            'event_name' => 'Fest', 'venue' => 'Hall', 'category' => $e->category, 'description' => $e->description,
            'event_date' => $e->event_date->format('Y-m-d'), 'start_time' => '10:00', 'end_time' => '14:00', 'capacity' => 20,
        ]))->assertRedirect('/organizer/events');
        $this->assertSame(ApprovalStatus::Approved, $e->fresh()->approval_status);

        // Venue change -> re-approval
        $this->actingAs($org)->put("/organizer/events/{$e->id}", $this->payload([
            'event_name' => 'Fest', 'venue' => 'New Hall', 'category' => $e->category, 'description' => $e->description,
            'event_date' => $e->event_date->format('Y-m-d'), 'start_time' => '10:00', 'end_time' => '14:00', 'capacity' => 20,
        ]));
        $this->assertSame(ApprovalStatus::Pending, $e->fresh()->approval_status);
    }

    public function test_organizer_cannot_edit_or_delete_someone_elses_event(): void
    {
        $a = User::factory()->organizer()->create();
        $b = User::factory()->organizer()->create();
        $e = CulturalEvent::factory()->approved()->ownedBy($a)->create();

        $this->actingAs($b)->get("/organizer/events/{$e->id}/edit")->assertForbidden();
        $this->actingAs($b)->put("/organizer/events/{$e->id}", $this->payload())->assertForbidden();
        $this->actingAs($b)->delete("/organizer/events/{$e->id}")->assertForbidden();
        $this->assertDatabaseHas('cultural_events', ['id' => $e->id]);
    }

    public function test_student_cannot_create_edit_or_delete(): void
    {
        $stu = User::factory()->student()->create();
        $e = CulturalEvent::factory()->approved()->create();
        $this->actingAs($stu)->post('/student/events', $this->payload())->assertForbidden();
        $this->actingAs($stu)->delete("/student/events/{$e->id}")->assertForbidden();
    }

    public function test_organizer_cannot_delete_event_with_active_registrations_but_admin_can(): void
    {
        $org = User::factory()->organizer()->create();
        $admin = User::factory()->admin()->create();
        $stu = User::factory()->student()->create();
        $e = CulturalEvent::factory()->approved()->ownedBy($org)->create();
        $this->actingAs($stu)->post("/student/events/{$e->id}/register");

        $this->actingAs($org)->delete("/organizer/events/{$e->id}")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/events/{$e->id}")->assertRedirect('/admin/events');
        $this->assertDatabaseMissing('cultural_events', ['id' => $e->id]);
        $this->assertSame(0, Registration::count()); // cascade
    }

    public function test_capacity_cannot_drop_below_confirmed_seats(): void
    {
        $admin = User::factory()->admin()->create();
        $e = CulturalEvent::factory()->approved()->capacity(5)->create();
        foreach (User::factory()->student()->count(3)->create() as $s) {
            $this->actingAs($s)->post("/student/events/{$e->id}/register");
        }

        $this->actingAs($admin)->put("/admin/events/{$e->id}", $this->payload(['capacity' => 2, 'event_date' => $e->event_date->format('Y-m-d')]))
            ->assertSessionHasErrors('capacity');
    }

    public function test_search_treats_percent_literally(): void
    {
        $admin = User::factory()->admin()->create();
        CulturalEvent::factory()->approved()->create(['event_name' => 'Alpha']);
        $this->actingAs($admin)->get('/admin/events?search=%25')->assertOk()->assertDontSee('Alpha');
    }

    public function test_not_found_page_renders_for_guests(): void
    {
        $this->get('/browse/events/9999')->assertNotFound();
        $this->get('/no/such/url')->assertNotFound();
    }
}
