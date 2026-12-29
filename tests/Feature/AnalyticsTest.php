<?php

namespace Tests\Feature;

use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_all_data_and_organizer_only_their_own(): void
    {
        $o1 = User::factory()->organizer()->create();
        $o2 = User::factory()->organizer()->create();
        $e1 = CulturalEvent::factory()->approved()->ownedBy($o1)->create(['event_name' => 'Mine', 'category' => 'Music']);
        $e2 = CulturalEvent::factory()->approved()->ownedBy($o2)->create(['event_name' => 'Theirs', 'category' => 'Dance']);

        foreach (User::factory()->student()->count(3)->create() as $s) { $this->actingAs($s)->post("/student/events/{$e1->id}/register"); }
        foreach (User::factory()->student()->count(2)->create() as $s) { $this->actingAs($s)->post("/student/events/{$e2->id}/register"); }
        Registration::where('cultural_event_id', $e1->id)->first()->forceFill(['attended_at' => now()])->save();

        $admin = $this->actingAs(User::factory()->admin()->create())->getJson('/admin/analytics/data')->assertOk()->json();
        $this->assertSame(5, $admin['kpis']['registrations']);
        $this->assertSame(1, $admin['kpis']['attended']);
        $this->assertEquals(20.0, $admin['kpis']['attendance_rate']);
        $this->assertCount(2, $admin['popular']['labels']);
        $this->assertSame('Mine', $admin['popular']['full_names'][0]);
        $this->assertEqualsCanonicalizing(['Music', 'Dance'], $admin['categories']['labels']);

        $org = $this->actingAs($o1)->getJson('/organizer/analytics/data')->assertOk()->json();
        $this->assertSame(3, $org['kpis']['registrations']);
        $this->assertSame(['Mine'], $org['popular']['full_names']);
        $this->assertSame(['Music'], $org['categories']['labels']);
        $this->assertCount(30, $org['timeline']['labels']);
        $this->assertSame(3, array_sum($org['timeline']['registered']));
    }

    public function test_filters_and_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $e = CulturalEvent::factory()->approved()->create(['category' => 'Music']);
        $this->actingAs(User::factory()->student()->create())->post("/student/events/{$e->id}/register");

        $this->actingAs($admin)->getJson('/admin/analytics/data?category=Dance')->assertOk()->assertJsonPath('kpis.registrations', 0);
        $this->actingAs($admin)->getJson('/admin/analytics/data?category=Music&days=7')->assertOk()->assertJsonPath('kpis.registrations', 1);
        $this->actingAs($admin)->getJson('/admin/analytics/data?days=0')->assertOk();
        $this->actingAs($admin)->getJson('/admin/analytics/data?days=999')->assertStatus(422);
        $this->actingAs($admin)->getJson('/admin/analytics/data?category=Hack')->assertStatus(422);
    }

    public function test_students_and_guests_cannot_read_analytics(): void
    {
        $this->getJson('/organizer/analytics/data')->assertStatus(401);
        $this->actingAs(User::factory()->student()->create())->getJson('/student/analytics/data')->assertForbidden();
    }

    public function test_page_renders(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/analytics')->assertOk()->assertSee('chartTimeline');
    }
}
