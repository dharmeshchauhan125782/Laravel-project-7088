<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\WaitlistPromoted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function student(): User { return User::factory()->student()->create(); }

    public function test_student_registers_and_gets_unique_qr_token(): void
    {
        $e = CulturalEvent::factory()->approved()->capacity(3)->create();
        $a = $this->student(); $b = $this->student();

        $this->actingAs($a)->post("/student/events/{$e->id}/register")->assertRedirect();
        $this->actingAs($b)->post("/student/events/{$e->id}/register");

        $ra = Registration::where('user_id', $a->id)->first();
        $rb = Registration::where('user_id', $b->id)->first();
        $this->assertSame(RegistrationStatus::Confirmed, $ra->status);
        $this->assertNotEmpty($ra->qr_token);
        $this->assertNotSame($ra->qr_token, $rb->qr_token);
        $this->assertSame(2, $e->confirmedRegistrations()->count());
    }

    public function test_duplicate_registration_is_blocked(): void
    {
        $e = CulturalEvent::factory()->approved()->capacity(5)->create();
        $s = $this->student();

        $this->actingAs($s)->post("/student/events/{$e->id}/register");
        $this->actingAs($s)->post("/student/events/{$e->id}/register")->assertSessionHas('error');

        $this->assertSame(1, Registration::count());
    }

    public function test_database_unique_key_blocks_duplicates_even_without_the_service(): void
    {
        $e = CulturalEvent::factory()->approved()->create();
        $s = $this->student();
        $make = fn () => (new Registration)->forceFill(['cultural_event_id' => $e->id, 'user_id' => $s->id, 'status' => 'confirmed'])->save();
        $make();
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $make();
    }

    public function test_event_never_overbooks_and_extra_students_are_waitlisted_in_order(): void
    {
        $e = CulturalEvent::factory()->approved()->capacity(2)->create();
        $users = User::factory()->student()->count(5)->create();
        foreach ($users as $u) {
            $this->actingAs($u)->post("/student/events/{$e->id}/register");
        }

        $this->assertSame(2, $e->confirmedRegistrations()->count());
        $this->assertSame(3, $e->waitlist()->count());
        $this->assertSame([3, 4, 5], $e->waitlist()->pluck('user_id')->map(fn ($id) => $users->search(fn ($u) => $u->id === $id) + 1)->all());
        $this->assertNull(Registration::where('user_id', $users[2]->id)->first()->qr_token); // waitlisted: no QR yet
    }

    public function test_cancel_promotes_first_waitlisted_student_and_notifies(): void
    {
        Notification::fake();
        $e = CulturalEvent::factory()->approved()->capacity(1)->create();
        [$a, $b, $c] = User::factory()->student()->count(3)->create();
        $this->actingAs($a)->post("/student/events/{$e->id}/register");
        $this->actingAs($b)->post("/student/events/{$e->id}/register");
        $this->actingAs($c)->post("/student/events/{$e->id}/register");

        $regA = Registration::where('user_id', $a->id)->first();
        $oldToken = $regA->qr_token;
        $this->actingAs($a)->delete("/student/registrations/{$regA->id}")->assertSessionHas('success');

        $regA->refresh();
        $this->assertSame(RegistrationStatus::Cancelled, $regA->status);
        $this->assertSame($oldToken, $regA->qr_token); // kept, but no longer accepted
        $this->assertNotNull($oldToken);

        $regB = Registration::where('user_id', $b->id)->first();
        $this->assertSame(RegistrationStatus::Confirmed, $regB->status);
        $this->assertNotEmpty($regB->qr_token);
        $this->assertSame(RegistrationStatus::Waitlisted, Registration::where('user_id', $c->id)->first()->status);
        $this->assertSame(1, $e->confirmedRegistrations()->count());
        Notification::assertSentTo($b, WaitlistPromoted::class);
        Notification::assertNotSentTo($c, WaitlistPromoted::class);
    }

    public function test_leaving_the_waitlist_does_not_free_a_seat(): void
    {
        $e = CulturalEvent::factory()->approved()->capacity(1)->create();
        [$a, $b] = User::factory()->student()->count(2)->create();
        $this->actingAs($a)->post("/student/events/{$e->id}/register");
        $this->actingAs($b)->post("/student/events/{$e->id}/register");
        $regB = Registration::where('user_id', $b->id)->first();

        $this->actingAs($b)->delete("/student/registrations/{$regB->id}");
        $this->assertSame(1, $e->confirmedRegistrations()->count());
        $this->assertTrue($regB->fresh()->isCancelled());
    }

    public function test_raising_capacity_promotes_waitlist(): void
    {
        $admin = User::factory()->admin()->create();
        $e = CulturalEvent::factory()->approved()->capacity(1)->create();
        foreach (User::factory()->student()->count(3)->create() as $u) {
            $this->actingAs($u)->post("/student/events/{$e->id}/register");
        }

        $this->actingAs($admin)->put("/admin/events/{$e->id}", [
            'event_name' => $e->event_name, 'category' => $e->category, 'description' => $e->description,
            'event_date' => $e->event_date->format('Y-m-d'), 'start_time' => '10:00', 'end_time' => '14:00', 'venue' => $e->venue,
            'capacity' => 3, 'organizer_name' => 'x', 'contact_email' => 'x@x.com', 'contact_number' => '9876543210', 'status' => 'Upcoming',
        ])->assertRedirect('/admin/events');

        $this->assertSame(3, $e->confirmedRegistrations()->count());
        $this->assertSame(0, $e->waitlist()->count());
    }

    public function test_can_reregister_after_cancelling(): void
    {
        $e = CulturalEvent::factory()->approved()->capacity(5)->create();
        $s = $this->student();
        $this->actingAs($s)->post("/student/events/{$e->id}/register");
        $reg = Registration::first();
        $this->actingAs($s)->delete("/student/registrations/{$reg->id}");
        $this->actingAs($s)->post("/student/events/{$e->id}/register")->assertRedirect();

        $this->assertSame(1, Registration::count());
        $this->assertTrue($reg->fresh()->isConfirmed());
    }

    public function test_cannot_register_for_unapproved_cancelled_or_past_events(): void
    {
        $s = $this->student();
        $pending = CulturalEvent::factory()->pending()->create();
        $cancelled = CulturalEvent::factory()->approved()->create(['status' => 'Cancelled']);
        $past = CulturalEvent::factory()->approved()->startingAt(now()->subDay())->create();

        $this->actingAs($s)->post("/student/events/{$pending->id}/register")->assertNotFound();
        $this->actingAs($s)->post("/student/events/{$cancelled->id}/register")->assertSessionHas('error');
        $this->actingAs($s)->post("/student/events/{$past->id}/register")->assertSessionHas('error');
        $this->assertSame(0, Registration::count());
    }

    public function test_only_students_can_register(): void
    {
        $e = CulturalEvent::factory()->approved()->create();
        $this->actingAs(User::factory()->organizer()->create())->post("/organizer/events/{$e->id}/register")->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post("/admin/events/{$e->id}/register")->assertForbidden();
        auth()->logout();
        $this->post("/student/events/{$e->id}/register")->assertRedirect('/student/login');
    }

    public function test_student_cannot_cancel_or_view_someone_elses_registration(): void
    {
        $e = CulturalEvent::factory()->approved()->create();
        [$a, $b] = User::factory()->student()->count(2)->create();
        $this->actingAs($a)->post("/student/events/{$e->id}/register");
        $reg = Registration::first();

        $this->actingAs($b)->delete("/student/registrations/{$reg->id}")->assertForbidden();
        $this->actingAs($b)->get("/student/registrations/{$reg->id}")->assertForbidden();
        $this->actingAs($b)->get("/student/registrations/{$reg->id}/qr")->assertForbidden();
        $this->assertTrue($reg->fresh()->isConfirmed());
    }

    public function test_ticket_page_renders_inline_svg_qr_and_download_route_returns_svg(): void
    {
        $e = CulturalEvent::factory()->approved()->create();
        $s = $this->student();
        $this->actingAs($s)->post("/student/events/{$e->id}/register");
        $reg = Registration::first();

        $this->actingAs($s)->get("/student/registrations/{$reg->id}")->assertOk()->assertSee('<svg', false)->assertSee($reg->ticket_code);
        $this->actingAs($s)->get("/student/registrations/{$reg->id}/qr")->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_my_registrations_and_dashboards_render_for_every_role(): void
    {
        $e = CulturalEvent::factory()->approved()->capacity(1)->create();
        [$a, $b] = User::factory()->student()->count(2)->create();
        $this->actingAs($a)->post("/student/events/{$e->id}/register");
        $this->actingAs($b)->post("/student/events/{$e->id}/register");

        $this->actingAs($b)->get('/student/my-registrations')->assertOk()->assertSee('Waitlist #1');
        $this->actingAs($b)->get('/student/dashboard')->assertOk();
        $this->actingAs($b)->get("/student/events/{$e->id}")->assertOk()->assertSee("You're on the waitlist", false);
        $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard')->assertOk();
        $this->actingAs(User::factory()->organizer()->create())->get('/organizer/dashboard')->assertOk();
    }
}
