<?php

namespace Tests\Feature;

use App\Models\CulturalEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_dashboard_counts_only_their_own_events(): void
    {
        $org = User::factory()->organizer()->create();
        CulturalEvent::factory()->pending()->ownedBy($org)->count(2)->create();
        CulturalEvent::factory()->approved()->ownedBy($org)->create();
        CulturalEvent::factory()->pending()->create(); // someone else's

        $this->actingAs($org)->get('/organizer/dashboard')->assertOk()
            ->assertViewHas('approvalCounts', ['pending' => 2, 'approved' => 1, 'rejected' => 0]);
    }

    public function test_admin_dashboard_has_people_totals_and_approvals_link(): void
    {
        User::factory()->student()->count(3)->create();
        User::factory()->organizer()->create();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard')->assertOk()
            ->assertViewHas('people', ['organizers' => 1, 'students' => 3])
            ->assertSee('/admin/approvals', false);
    }

    public function test_a_student_cannot_open_another_students_ticket(): void
    {
        $event = CulturalEvent::factory()->approved()->create();
        [$a, $b] = User::factory()->student()->count(2)->create();
        $this->actingAs($a)->post("/student/events/{$event->id}/register");
        $id = $a->registrations()->value('id');

        $this->actingAs($b)->get("/student/registrations/{$id}")->assertForbidden();
        $this->actingAs($b)->get("/student/registrations/{$id}/qr")->assertForbidden();
    }
}
