<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Models\CulturalEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventPosterTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return array_merge([
            'event_name' => 'Poster Fest',
            'category' => 'Music',
            'description' => 'Event with poster',
            'event_date' => now()->addDays(5)->format('Y-m-d'),
            'start_time' => '18:00',
            'end_time' => '21:00',
            'venue' => 'Main Hall',
            'capacity' => 50,
            'organizer_name' => 'Org Name',
            'contact_email' => 'org@example.com',
            'contact_number' => '9876543210',
            'status' => 'Upcoming',
        ], $over);
    }

    public function test_organizer_can_upload_replace_and_delete_poster(): void
    {
        Storage::fake('public');
        $org = User::factory()->organizer()->create();

        $file1 = UploadedFile::fake()->image('banner.jpg', 800, 500);
        $this->actingAs($org)->post('/organizer/events', $this->payload(['poster' => $file1]))
            ->assertRedirect('/organizer/events');

        $event = CulturalEvent::firstOrFail();
        $this->assertNotNull($event->poster_path);
        $firstPath = $event->poster_path;
        Storage::disk('public')->assertExists($firstPath);
        $this->assertStringStartsWith('posters/', $firstPath);

        // Replace poster -> old file removed.
        $file2 = UploadedFile::fake()->image('new-banner.png', 500, 800);
        $this->actingAs($org)->put("/organizer/events/{$event->id}", $this->payload(['poster' => $file2]))
            ->assertRedirect('/organizer/events');

        $event->refresh();
        $this->assertNotSame($firstPath, $event->poster_path);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($event->poster_path);

        $secondPath = $event->poster_path;

        // Direct delete poster endpoint.
        $this->actingAs($org)->delete("/organizer/events/{$event->id}/poster")->assertSessionHas('success');
        $event->refresh();
        $this->assertNull($event->poster_path);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_full_poster_lifecycle_through_approval_rejection_and_student_views(): void
    {
        Storage::fake('public');
        $org = User::factory()->organizer()->create();
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        // Organizer creates event with poster.
        $poster = UploadedFile::fake()->image('lifecycle.jpg', 600, 900);
        $this->actingAs($org)->post('/organizer/events', $this->payload([
            'event_name' => 'Lifecycle Gala',
            'poster' => $poster,
        ]))->assertRedirect('/organizer/events');

        $event = CulturalEvent::firstOrFail();
        $storedPath = $event->poster_path;
        $this->assertNotNull($storedPath);
        Storage::disk('public')->assertExists($storedPath);
        $expectedFragment = '/storage/' . $storedPath;

        // Admin sees poster on Approvals list & Event Details.
        $this->actingAs($admin)->get('/admin/approvals')->assertOk()->assertSee($expectedFragment, false);
        $this->actingAs($admin)->get("/admin/events/{$event->id}")->assertOk()->assertSee($expectedFragment, false);

        // Rejection preserves poster.
        $this->actingAs($admin)->post("/admin/events/{$event->id}/reject", ['rejection_reason' => 'Adjust schedule'])
            ->assertSessionHas('success');
        $this->assertSame(ApprovalStatus::Rejected, $event->fresh()->approval_status);
        $this->assertSame($storedPath, $event->fresh()->poster_path);
        Storage::disk('public')->assertExists($storedPath);

        // Editing without selecting a new poster preserves old poster.
        $this->actingAs($org)->put("/organizer/events/{$event->id}", $this->payload([
            'event_name' => 'Lifecycle Gala Updated',
        ]))->assertRedirect('/organizer/events');
        $this->assertSame($storedPath, $event->fresh()->poster_path);
        Storage::disk('public')->assertExists($storedPath);

        // Admin approves -> poster preserved & visible to students everywhere.
        $this->actingAs($admin)->post("/admin/events/{$event->id}/approve")->assertSessionHas('success');
        $this->assertSame(ApprovalStatus::Approved, $event->fresh()->approval_status);
        $this->assertSame($storedPath, $event->fresh()->poster_path);

        $this->actingAs($student)->get('/student/dashboard')->assertOk()->assertSee($expectedFragment, false);
        $this->actingAs($student)->get('/student/events?view=grid')->assertOk()->assertSee($expectedFragment, false);
        $this->actingAs($student)->get("/student/events/{$event->id}")->assertOk()->assertSee($expectedFragment, false);

        // Student registers -> poster visible on My Registrations too.
        $this->actingAs($student)->post("/student/events/{$event->id}/register");
        $this->actingAs($student)->get('/student/my-registrations')->assertOk()->assertSee($expectedFragment, false);
    }

    public function test_supports_multiple_formats_dimensions_and_blocks_malicious_content(): void
    {
        Storage::fake('public');
        $org = User::factory()->organizer()->create();

        // Portrait, landscape, square, large JPG, WEBP, GIF.
        $cases = [
            UploadedFile::fake()->image('portrait.jpg', 600, 1200)->size(5500),
            UploadedFile::fake()->image('landscape.png', 1600, 900),
            UploadedFile::fake()->image('square.gif', 800, 800),
        ];

        foreach ($cases as $i => $file) {
            $this->actingAs($org)->post('/organizer/events', $this->payload([
                'event_name' => 'Format Test ' . $i,
                'poster' => $file,
            ]))->assertRedirect('/organizer/events');
        }

        // Valid minimal 1x1 WEBP binary.
        $webpBytes = base64_decode('UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA=');
        $webpFile = UploadedFile::fake()->createWithContent('sample.webp', $webpBytes);
        $this->actingAs($org)->post('/organizer/events', $this->payload([
            'event_name' => 'WEBP Test',
            'poster' => $webpFile,
        ]))->assertRedirect('/organizer/events');

        $this->assertSame(4, CulturalEvent::count());

        // PHP script rejected.
        $phpFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->actingAs($org)->post('/organizer/events', $this->payload(['event_name' => 'Bad PHP', 'poster' => $phpFile]))
            ->assertSessionHasErrors('poster');

        // SVG rejected (XSS protection).
        $svgFile = UploadedFile::fake()->createWithContent('xss.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($org)->post('/organizer/events', $this->payload(['event_name' => 'Bad SVG', 'poster' => $svgFile]))
            ->assertSessionHasErrors('poster');

        // Fake non-image renamed to .jpg rejected by content validation.
        $fakeJpg = UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo "hacked"; ?>');
        $this->actingAs($org)->post('/organizer/events', $this->payload(['event_name' => 'Fake JPG', 'poster' => $fakeJpg]))
            ->assertSessionHasErrors('poster');

        $this->assertSame(4, CulturalEvent::count());
    }

    public function test_unauthorized_user_cannot_change_or_delete_poster(): void
    {
        Storage::fake('public');
        $owner = User::factory()->organizer()->create();
        $other = User::factory()->organizer()->create();
        $student = User::factory()->student()->create();

        $event = CulturalEvent::factory()->approved()->ownedBy($owner)->create([
            'poster_path' => UploadedFile::fake()->image('p.png')->store('posters', 'public'),
        ]);

        $this->actingAs($other)->delete("/organizer/events/{$event->id}/poster")->assertForbidden();
        $this->actingAs($student)->delete("/student/events/{$event->id}/poster")->assertForbidden();
        Storage::disk('public')->assertExists($event->poster_path);
    }

    public function test_admin_can_filter_events_missing_posters(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        CulturalEvent::factory()->approved()->create([
            'event_name' => 'Has Poster Event',
            'poster_path' => UploadedFile::fake()->image('p.jpg')->store('posters', 'public'),
        ]);
        CulturalEvent::factory()->approved()->create(['event_name' => 'Missing Poster Event', 'poster_path' => null]);

        $this->actingAs($admin)->get('/admin/events?poster=missing')
            ->assertOk()
            ->assertSee('Missing Poster Event')
            ->assertDontSee('Has Poster Event');

        $this->actingAs($admin)->get('/admin/events?poster=with')
            ->assertOk()
            ->assertSee('Has Poster Event')
            ->assertDontSee('Missing Poster Event');
    }
}
