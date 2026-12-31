<?php

namespace Tests\Feature;

use App\Models\CulturalEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_pages_render_for_all_roles_and_block_guests(): void
    {
        $this->get('/student/calendar')->assertRedirect('/student/login');

        foreach (['admin', 'organizer', 'student'] as $role) {
            $user = User::factory()->{$role}()->create();
            $this->actingAs($user)->get("/{$role}/calendar")->assertOk()->assertSee('Event Calendar');
            auth()->logout();
        }
    }

    public function test_admin_sees_all_events_in_calendar_feed(): void
    {
        $admin = User::factory()->admin()->create();
        $o1 = User::factory()->organizer()->create();
        $o2 = User::factory()->organizer()->create();

        CulturalEvent::factory()->approved()->ownedBy($o1)->create(['event_name' => 'Public Event']);
        CulturalEvent::factory()->pending()->ownedBy($o2)->create(['event_name' => 'Pending Event']);

        $this->actingAs($admin)->getJson('/admin/calendar/events')
            ->assertOk()
            ->assertJsonFragment(['event_name' => 'Public Event'])
            ->assertJsonFragment(['event_name' => 'Pending Event']);
    }

    public function test_organizer_only_sees_their_own_events(): void
    {
        $o1 = User::factory()->organizer()->create();
        $o2 = User::factory()->organizer()->create();

        CulturalEvent::factory()->approved()->ownedBy($o1)->create(['event_name' => 'Mine Approved']);
        CulturalEvent::factory()->pending()->ownedBy($o1)->create(['event_name' => 'Mine Pending']);
        CulturalEvent::factory()->approved()->ownedBy($o2)->create(['event_name' => 'Other Org Event']);

        $this->actingAs($o1)->getJson('/organizer/calendar/events')
            ->assertOk()
            ->assertJsonFragment(['event_name' => 'Mine Approved'])
            ->assertJsonFragment(['event_name' => 'Mine Pending'])
            ->assertJsonMissing(['event_name' => 'Other Org Event']);
    }

    public function test_student_only_sees_approved_events_and_identifies_registered_ones(): void
    {
        $student = User::factory()->student()->create();
        $registered = CulturalEvent::factory()->approved()->create(['event_name' => 'Registered Fest']);
        $other = CulturalEvent::factory()->approved()->create(['event_name' => 'Open Fest']);
        CulturalEvent::factory()->pending()->create(['event_name' => 'Hidden Pending']);
        CulturalEvent::factory()->rejected()->create(['event_name' => 'Hidden Rejected']);

        $this->actingAs($student)->post("/student/events/{$registered->id}/register");

        $response = $this->actingAs($student)->getJson('/student/calendar/events')->assertOk();
        $response->assertJsonFragment(['event_name' => 'Registered Fest', 'is_registered' => true]);
        $response->assertJsonFragment(['event_name' => 'Open Fest', 'is_registered' => false]);
        $response->assertJsonMissing(['event_name' => 'Hidden Pending']);
        $response->assertJsonMissing(['event_name' => 'Hidden Rejected']);

        $this->actingAs($student)->getJson('/student/calendar/events?registered=1')
            ->assertOk()
            ->assertJsonFragment(['event_name' => 'Registered Fest'])
            ->assertJsonMissing(['event_name' => 'Open Fest']);
    }

    public function test_calendar_filters_by_category_and_status(): void
    {
        $admin = User::factory()->admin()->create();
        CulturalEvent::factory()->approved()->create(['event_name' => 'Music Show', 'category' => 'Music', 'status' => 'Upcoming']);
        CulturalEvent::factory()->approved()->create(['event_name' => 'Drama Past', 'category' => 'Drama', 'status' => 'Completed']);

        $this->actingAs($admin)->getJson('/admin/calendar/events?category=Music&status=Upcoming')
            ->assertOk()
            ->assertJsonFragment(['event_name' => 'Music Show'])
            ->assertJsonMissing(['event_name' => 'Drama Past']);
    }
}
