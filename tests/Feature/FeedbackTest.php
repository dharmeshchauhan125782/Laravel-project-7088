<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\CulturalEvent;
use App\Models\EventFeedback;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function attend(CulturalEvent $event, User $student): Registration
    {
        $reg = (new Registration)->forceFill([
            'cultural_event_id' => $event->id,
            'user_id' => $student->id,
            'status' => RegistrationStatus::Confirmed,
            'qr_token' => Registration::newToken(),
            'attended_at' => now()->subDay(),
        ]);
        $reg->save();

        return $reg;
    }

    private function validPayload(array $over = []): array
    {
        return array_merge([
            'overall_rating' => 5,
            'organization_rating' => 4,
            'management_rating' => 5,
            'experience_rating' => 5,
            'review' => 'Amazing cultural night with great performances!',
            'suggestions' => 'Add more seating near the stage.',
        ], $over);
    }

    public function test_only_attended_students_can_submit_feedback_for_completed_events(): void
    {
        $completed = CulturalEvent::factory()->approved()->create([
            'status' => 'Completed',
            'event_date' => now()->subDays(2),
        ]);
        $upcoming = CulturalEvent::factory()->approved()->create([
            'status' => 'Upcoming',
            'event_date' => now()->addDays(5),
        ]);

        $attended = User::factory()->student()->create();
        $absent = User::factory()->student()->create();

        $this->attend($completed, $attended);
        (new Registration)->forceFill([
            'cultural_event_id' => $completed->id,
            'user_id' => $absent->id,
            'status' => RegistrationStatus::Confirmed,
            'qr_token' => Registration::newToken(),
        ])->save();

        // Absent student blocked.
        $this->actingAs($absent)->post("/student/events/{$completed->id}/feedback", $this->validPayload())->assertForbidden();
        // Upcoming event blocked.
        $this->actingAs($attended)->post("/student/events/{$upcoming->id}/feedback", $this->validPayload())->assertForbidden();

        // Eligible student submits successfully.
        $this->actingAs($attended)->post("/student/events/{$completed->id}/feedback", $this->validPayload())
            ->assertRedirect('/student/feedback');
        $this->assertSame(1, EventFeedback::count());

        // Duplicate blocked.
        $this->actingAs($attended)->post("/student/events/{$completed->id}/feedback", $this->validPayload())->assertForbidden();
    }

    public function test_student_can_edit_own_feedback_within_window_and_not_others(): void
    {
        $event = CulturalEvent::factory()->approved()->create(['status' => 'Completed', 'event_date' => now()->subDays(2)]);
        [$s1, $s2] = User::factory()->student()->count(2)->create();
        $this->attend($event, $s1);

        $this->actingAs($s1)->post("/student/events/{$event->id}/feedback", $this->validPayload());
        $fb = EventFeedback::firstOrFail();

        $this->actingAs($s1)->put("/student/feedback/{$fb->id}", $this->validPayload(['overall_rating' => 4, 'review' => 'Updated review text here.']))
            ->assertRedirect('/student/feedback');
        $this->assertSame(4, $fb->fresh()->overall_rating);

        auth()->logout();
        $this->actingAs($s2)->put("/student/feedback/{$fb->id}", $this->validPayload())->assertForbidden();
    }

    public function test_organizer_sees_only_own_event_feedback_and_admin_can_moderate(): void
    {
        $o1 = User::factory()->organizer()->create();
        $o2 = User::factory()->organizer()->create();
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $e1 = CulturalEvent::factory()->approved()->ownedBy($o1)->create(['status' => 'Completed', 'event_date' => now()->subDays(2), 'event_name' => 'Org1 Fest']);
        $e2 = CulturalEvent::factory()->approved()->ownedBy($o2)->create(['status' => 'Completed', 'event_date' => now()->subDays(2), 'event_name' => 'Org2 Fest']);
        $this->attend($e1, $student);
        $this->attend($e2, $student);

        $this->actingAs($student)->post("/student/events/{$e1->id}/feedback", $this->validPayload(['review' => 'Great Org1 review here!']));
        $this->actingAs($student)->post("/student/events/{$e2->id}/feedback", $this->validPayload(['review' => 'Secret Org2 review here!']));
        auth()->logout();

        $this->actingAs($o1)->get('/organizer/feedback-reviews')
            ->assertOk()
            ->assertSee('Great Org1 review here!')
            ->assertDontSee('Secret Org2 review here!');

        // Admin hides inappropriate review.
        $fb1 = EventFeedback::where('cultural_event_id', $e1->id)->firstOrFail();
        $this->actingAs($admin)->post("/admin/feedback/{$fb1->id}/moderate", [
            'action' => 'hide',
            'moderation_reason' => 'Spam content detected',
        ])->assertSessionHas('success');

        $this->assertTrue($fb1->fresh()->is_hidden);

        // Hidden review no longer appears in organizer dashboard.
        auth()->logout();
        $this->actingAs($o1)->get('/organizer/feedback-reviews')
            ->assertOk()
            ->assertDontSee('Great Org1 review here!');
    }
}
