<?php

namespace Tests\Feature;

use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function setupEvent(?User $org = null, $start = null): array
    {
        $org ??= User::factory()->organizer()->create();
        $e = CulturalEvent::factory()->approved()->ownedBy($org)->startingAt($start ?? now()->addMinutes(30))->capacity(10)->create();
        $s = User::factory()->student()->create();
        $this->actingAs($s)->post("/student/events/{$e->id}/register");
        auth()->logout();

        return [$org, $e, $s, Registration::where('user_id', $s->id)->first()];
    }

    public function test_scan_marks_attendance_once(): void
    {
        [$org, $e, $s, $reg] = $this->setupEvent();

        $this->actingAs($org)->postJson('/organizer/attendance/scan', ['token' => $reg->qr_payload, 'event_id' => $e->id])
            ->assertOk()->assertJson(['ok' => true, 'attendee' => $s->name, 'checked_in' => 1, 'total' => 1]);
        $this->assertNotNull($reg->fresh()->attended_at);
        $this->assertSame($org->id, $reg->fresh()->checked_in_by);

        $this->actingAs($org)->postJson('/organizer/attendance/scan', ['token' => $reg->qr_payload])
            ->assertStatus(409)->assertJson(['ok' => false, 'reason' => 'duplicate']);
    }

    public function test_raw_token_without_prefix_is_also_accepted(): void
    {
        [$org, , , $reg] = $this->setupEvent();
        $this->actingAs($org)->postJson('/organizer/attendance/scan', ['token' => $reg->qr_token])->assertOk();
    }

    public function test_invalid_and_cancelled_qr_codes_are_rejected(): void
    {
        [$org, $e, $s, $reg] = $this->setupEvent();
        $payload = $reg->qr_payload;

        $this->actingAs($org)->postJson('/organizer/attendance/scan', ['token' => 'CEMS:doesnotexist'])->assertStatus(404);

        $this->actingAs($s)->delete("/student/registrations/{$reg->id}");
        $this->actingAs($org)->postJson('/organizer/attendance/scan', ['token' => $payload])->assertStatus(422)->assertJson(['reason' => 'cancelled']);
        auth()->logout();
        $this->actingAs($s)->get("/student/registrations/{$reg->id}/qr")->assertNotFound();
        $this->assertNull($reg->fresh()->attended_at);
    }

    public function test_other_organizers_cannot_scan_and_students_cannot_scan(): void
    {
        [$org, $e, $s, $reg] = $this->setupEvent();
        $other = User::factory()->organizer()->create();

        $this->actingAs($other)->postJson('/organizer/attendance/scan', ['token' => $reg->qr_payload])->assertStatus(403);
        $this->actingAs($s)->postJson('/student/attendance/scan', ['token' => $reg->qr_payload])->assertStatus(403);
        $this->assertNull($reg->fresh()->attended_at);
    }

    public function test_admin_can_scan_any_event(): void
    {
        [, , , $reg] = $this->setupEvent();
        $this->actingAs(User::factory()->admin()->create())->postJson('/admin/attendance/scan', ['token' => $reg->qr_payload])->assertOk();
    }

    public function test_ticket_for_a_different_event_is_rejected_when_scanner_is_locked_to_an_event(): void
    {
        [$org, $e, , $reg] = $this->setupEvent();
        $other = CulturalEvent::factory()->approved()->ownedBy($org)->create();

        $this->actingAs($org)->postJson('/organizer/attendance/scan', ['token' => $reg->qr_payload, 'event_id' => $other->id])
            ->assertStatus(422)->assertJson(['reason' => 'wrong_event']);
    }

    public function test_checkin_is_closed_long_before_the_event(): void
    {
        [$org, , , $reg] = $this->setupEvent(null, now()->addDays(3));
        $this->actingAs($org)->postJson('/organizer/attendance/scan', ['token' => $reg->qr_payload])
            ->assertStatus(422)->assertJson(['reason' => 'window_closed']);
    }

    public function test_waitlisted_registrations_cannot_be_checked_in_manually(): void
    {
        $org = User::factory()->organizer()->create();
        $e = CulturalEvent::factory()->approved()->ownedBy($org)->capacity(1)->create();
        [$a, $b] = User::factory()->student()->count(2)->create();
        $this->actingAs($a)->post("/student/events/{$e->id}/register");
        $this->actingAs($b)->post("/student/events/{$e->id}/register");
        $wait = Registration::where('user_id', $b->id)->first();

        $this->actingAs($org)->patch("/organizer/events/{$e->id}/attendees/{$wait->id}", ['attended' => 1])->assertSessionHas('error');
        $this->assertNull($wait->fresh()->attended_at);
    }

    public function test_manual_attendance_toggle_and_roster_and_csv_authorization(): void
    {
        [$org, $e, $s, $reg] = $this->setupEvent();
        $other = User::factory()->organizer()->create();

        $this->actingAs($org)->get("/organizer/events/{$e->id}/attendees")->assertOk()->assertSee($s->name);
        $this->actingAs($org)->patch("/organizer/events/{$e->id}/attendees/{$reg->id}", ['attended' => 1])->assertSessionHas('success');
        $this->assertNotNull($reg->fresh()->attended_at);
        $this->actingAs($org)->patch("/organizer/events/{$e->id}/attendees/{$reg->id}", ['attended' => 0]);
        $this->assertNull($reg->fresh()->attended_at);

        $this->actingAs($other)->get("/organizer/events/{$e->id}/attendees")->assertForbidden();
        $this->actingAs($other)->get("/organizer/events/{$e->id}/attendees/export")->assertForbidden();
        $this->actingAs($s)->get("/student/events/{$e->id}/attendees")->assertForbidden();
        $this->actingAs($org)->get("/organizer/events/{$e->id}/attendees/export")->assertOk()->assertDownload();
    }

    public function test_scanner_page_renders(): void
    {
        [$org] = $this->setupEvent();
        $this->actingAs($org)->get('/organizer/attendance/scan')->assertOk()->assertSee('QR check-in');
    }
}
