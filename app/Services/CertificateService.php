<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Certificate;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CertificateService
{
    public function isEligible(Registration $registration): bool
    {
        $registration->loadMissing('event');

        return $registration->status === RegistrationStatus::Confirmed
            && $registration->attended_at !== null
            && $registration->event !== null
            && $registration->event->isApproved();
    }

    public function issueForRegistration(Registration $registration, User $issuer): Certificate
    {
        return DB::transaction(function () use ($registration, $issuer) {
            $locked = Registration::with(['event', 'user', 'certificate'])
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->isEligible($locked)) {
                throw new InvalidArgumentException('Only confirmed participants with recorded attendance are eligible for a certificate.');
            }

            if ($locked->certificate) {
                throw new InvalidArgumentException("A certificate has already been issued to {$locked->user->name} for this event.");
            }

            $event = $locked->event;
            $certificate = (new Certificate)->forceFill([
                'cultural_event_id' => $event->id,
                'registration_id' => $locked->id,
                'user_id' => $locked->user_id,
                'issued_by' => $issuer->id,
                'certificate_number' => Certificate::generateNumber($event),
                'student_name' => $locked->user->name,
                'event_name' => $event->event_name,
                'event_date' => $event->event_date->format('Y-m-d'),
                'organizer_name' => $event->organizer_name,
                'issued_at' => now(),
                'status' => Certificate::STATUS_VALID,
            ]);

            try {
                $certificate->save();
            } catch (UniqueConstraintViolationException) {
                throw new InvalidArgumentException('A certificate has already been issued for this student and event.');
            }

            ActivityLogger::log(
                'certificate.issued',
                'certificates',
                "Issued certificate {$certificate->certificate_number} to {$certificate->student_name} for \"{$certificate->event_name}\".",
                $certificate,
                $issuer
            );

            return $certificate;
        });
    }

    /**
     * @return array{issued: int, skipped: int}
     */
    public function issueBulkForEvent(CulturalEvent $event, User $issuer): array
    {
        $registrations = $event->registrations()
            ->with(['user', 'certificate', 'event'])
            ->where('status', RegistrationStatus::Confirmed->value)
            ->whereNotNull('attended_at')
            ->get();

        $issued = 0;
        $skipped = 0;

        foreach ($registrations as $registration) {
            if ($registration->certificate) {
                $skipped++;
                continue;
            }

            try {
                $this->issueForRegistration($registration, $issuer);
                $issued++;
            } catch (InvalidArgumentException) {
                $skipped++;
            }
        }

        if ($issued > 0) {
            ActivityLogger::log(
                'certificate.bulk_issued',
                'certificates',
                "Bulk issued {$issued} certificate(s) for \"{$event->event_name}\" ({$skipped} already issued).",
                $event,
                $issuer
            );
        }

        return ['issued' => $issued, 'skipped' => $skipped];
    }

    public function reissue(Certificate $certificate, User $issuer): Certificate
    {
        if ($certificate->isRevoked()) {
            throw new InvalidArgumentException('Revoked certificates cannot be reissued.');
        }

        $certificate->loadMissing(['user', 'event', 'registration']);

        if (! $certificate->registration || ! $this->isEligible($certificate->registration)) {
            throw new InvalidArgumentException('This participant is no longer eligible for a certificate.');
        }

        $certificate->forceFill([
            'student_name' => $certificate->user->name,
            'event_name' => $certificate->event->event_name,
            'event_date' => $certificate->event->event_date->format('Y-m-d'),
            'organizer_name' => $certificate->event->organizer_name,
            'reissued_at' => now(),
            'reissue_count' => $certificate->reissue_count + 1,
            'issued_by' => $issuer->id,
        ])->save();

        ActivityLogger::log(
            'certificate.reissued',
            'certificates',
            "Reissued certificate {$certificate->certificate_number} to {$certificate->student_name}.",
            $certificate,
            $issuer
        );

        return $certificate;
    }

    public function revoke(Certificate $certificate, User $admin, string $reason): Certificate
    {
        if ($certificate->isRevoked()) {
            throw new InvalidArgumentException('This certificate is already revoked.');
        }

        $certificate->forceFill([
            'status' => Certificate::STATUS_REVOKED,
            'revoked_by' => $admin->id,
            'revoked_at' => now(),
            'revocation_reason' => trim($reason),
        ])->save();

        ActivityLogger::log(
            'certificate.revoked',
            'certificates',
            "Revoked certificate {$certificate->certificate_number} ({$certificate->student_name}). Reason: {$reason}",
            $certificate,
            $admin
        );

        return $certificate;
    }

    public function renderPdf(Certificate $certificate)
    {
        $certificate->loadMissing(['event', 'user']);

        $data = [
            'certificate' => $certificate,
            'institutionName' => config('events.institution_name', config('app.name')),
            'institutionSubtitle' => config('events.institution_subtitle', 'Office of Student & Cultural Affairs'),
            'verifyUrl' => route('certificates.verify', ['number' => $certificate->certificate_number]),
            'isPdf' => true,
        ];

        return Pdf::loadView('certificates.template', $data)
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
                'dpi' => 150,
            ]);
    }

    public function verify(string $certificateNumber): ?Certificate
    {
        $normalized = strtoupper(trim($certificateNumber));
        if ($normalized === '') {
            return null;
        }

        return Certificate::with(['event', 'user', 'revoker'])
            ->where('certificate_number', $normalized)
            ->first();
    }
}
