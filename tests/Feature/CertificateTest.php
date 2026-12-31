<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\Certificate;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    private function makeRegistration(CulturalEvent $event, User $student, RegistrationStatus $status, bool $attended): Registration
    {
        $reg = (new Registration)->forceFill([
            'cultural_event_id' => $event->id,
            'user_id' => $student->id,
            'status' => $status,
            'qr_token' => $status === RegistrationStatus::Confirmed ? Registration::newToken() : null,
            'waitlisted_at' => $status === RegistrationStatus::Waitlisted ? now() : null,
            'cancelled_at' => $status === RegistrationStatus::Cancelled ? now() : null,
            'attended_at' => $attended ? now() : null,
        ]);
        $reg->save();

        return $reg;
    }

    public function test_only_attended_confirmed_participants_receive_certificates(): void
    {
        $org = User::factory()->organizer()->create();
        $event = CulturalEvent::factory()->approved()->ownedBy($org)->create(['status' => 'Completed', 'event_date' => now()->subDays(2)]);

        $attended = User::factory()->student()->create(['name' => 'Aarav Attended']);
        $absent = User::factory()->student()->create(['name' => 'Diya Absent']);
        $waitlisted = User::factory()->student()->create(['name' => 'Kabir Waitlisted']);
        $cancelled = User::factory()->student()->create(['name' => 'Ishita Cancelled']);

        $rAtt = $this->makeRegistration($event, $attended, RegistrationStatus::Confirmed, true);
        $rAbs = $this->makeRegistration($event, $absent, RegistrationStatus::Confirmed, false);
        $rWait = $this->makeRegistration($event, $waitlisted, RegistrationStatus::Waitlisted, false);
        $rCan = $this->makeRegistration($event, $cancelled, RegistrationStatus::Cancelled, false);

        $this->actingAs($org)->post("/organizer/events/{$event->id}/certificates/{$rAbs->id}")->assertSessionHas('error');
        $this->actingAs($org)->post("/organizer/events/{$event->id}/certificates/{$rWait->id}")->assertSessionHas('error');
        $this->actingAs($org)->post("/organizer/events/{$event->id}/certificates/{$rCan->id}")->assertSessionHas('error');
        $this->assertSame(0, Certificate::count());

        // Eligible attendee succeeds.
        $this->actingAs($org)->post("/organizer/events/{$event->id}/certificates/{$rAtt->id}")->assertSessionHas('success');
        $this->assertSame(1, Certificate::count());

        // Duplicate issuance blocked.
        $this->actingAs($org)->post("/organizer/events/{$event->id}/certificates/{$rAtt->id}")->assertSessionHas('error');
        $this->assertSame(1, Certificate::count());
    }

    public function test_bulk_issue_and_pdf_download_and_isolation(): void
    {
        $org = User::factory()->organizer()->create();
        $otherOrg = User::factory()->organizer()->create();
        $event = CulturalEvent::factory()->approved()->ownedBy($org)->create(['status' => 'Completed', 'event_date' => now()->subDays(1)]);

        [$s1, $s2, $s3] = User::factory()->student()->count(3)->create();
        $this->makeRegistration($event, $s1, RegistrationStatus::Confirmed, true);
        $this->makeRegistration($event, $s2, RegistrationStatus::Confirmed, true);
        $this->makeRegistration($event, $s3, RegistrationStatus::Confirmed, false);

        // Other organizer cannot issue.
        $this->actingAs($otherOrg)->post("/organizer/events/{$event->id}/certificates/bulk")->assertForbidden();

        // Owner bulk issues -> exactly 2 certificates.
        $this->actingAs($org)->post("/organizer/events/{$event->id}/certificates/bulk")->assertSessionHas('success');
        $this->assertSame(2, Certificate::count());

        $cert1 = Certificate::where('user_id', $s1->id)->firstOrFail();

        // Student downloads own PDF.
        auth()->logout();
        $pdfResp = $this->actingAs($s1)->get("/student/certificates/{$cert1->id}/download")->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfResp->getContent());

        // Another student cannot access it.
        auth()->logout();
        $this->actingAs($s2)->get("/student/certificates/{$cert1->id}")->assertForbidden();
        $this->actingAs($s2)->get("/student/certificates/{$cert1->id}/download")->assertForbidden();
    }

    public function test_admin_revocation_marks_certificate_invalid_on_verify(): void
    {
        $admin = User::factory()->admin()->create();
        $org = User::factory()->organizer()->create();
        $student = User::factory()->student()->create();
        $event = CulturalEvent::factory()->approved()->ownedBy($org)->create(['status' => 'Completed', 'event_date' => now()->subDays(1)]);
        $reg = $this->makeRegistration($event, $student, RegistrationStatus::Confirmed, true);

        $this->actingAs($org)->post("/organizer/events/{$event->id}/certificates/{$reg->id}");
        $cert = Certificate::firstOrFail();

        // Valid on public verification.
        $this->get("/certificates/verify/{$cert->certificate_number}")
            ->assertOk()
            ->assertSee('Authentic')
            ->assertSee($student->name);

        // Revoke by admin.
        $this->actingAs($admin)->post("/admin/certificates/{$cert->id}/revoke", [
            'revocation_reason' => 'Attendance record was invalid',
        ])->assertSessionHas('success');

        // Public verification now shows revoked / invalid.
        $this->get("/certificates/verify/{$cert->certificate_number}")
            ->assertOk()
            ->assertSee('Certificate Revoked')
            ->assertSee('Attendance record was invalid');

        // Organizer cannot reissue revoked certificate.
        auth()->logout();
        $this->actingAs($org)->post("/organizer/certificates/{$cert->id}/reissue")->assertForbidden();
    }

    public function test_admin_cannot_issue_certificates_directly(): void
    {
        $admin = User::factory()->admin()->create();
        $org = User::factory()->organizer()->create();
        $student = User::factory()->student()->create();
        $event = CulturalEvent::factory()->approved()->ownedBy($org)->create(['status' => 'Completed', 'event_date' => now()->subDays(1)]);
        $reg = $this->makeRegistration($event, $student, RegistrationStatus::Confirmed, true);

        $this->actingAs($admin)->post("/admin/events/{$event->id}/certificates/{$reg->id}")->assertForbidden();
    }
}
