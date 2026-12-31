<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Models\Certificate;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Services\ActivityLogger;
use App\Services\CertificateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class CertificateController extends Controller
{
    public function __construct(private CertificateService $service)
    {
    }

    /** Role-aware certificates landing page for Admin and Organizer. */
    public function index(Request $request): View
    {
        return $request->user()->isAdmin()
            ? $this->adminIndex($request)
            : $this->organizerIndex($request);
    }

    /** Organizer hub: their events + eligible/issued counts + issuance history. */
    public function organizerIndex(Request $request): View
    {
        $organizer = $request->user();

        $events = CulturalEvent::query()
            ->where('organizer_id', $organizer->id)
            ->approved()
            ->withCount([
                'registrations as confirmed_count' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
                'registrations as attended_count' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value)->whereNotNull('attended_at'),
                'certificates as issued_count' => fn ($q) => $q->where('status', Certificate::STATUS_VALID),
            ])
            ->orderByDesc('event_date')
            ->get();

        $history = Certificate::query()
            ->whereHas('event', fn ($q) => $q->where('organizer_id', $organizer->id))
            ->with(['event:id,event_name,event_date', 'user:id,name,email'])
            ->latest('issued_at')
            ->paginate(15)
            ->withQueryString();

        return view('certificates.organizer-index', compact('events', 'history'));
    }

    /** Organizer management screen for a single event's participants & certificates. */
    public function eventIndex(CulturalEvent $event): View
    {
        $this->authorize('issueForEvent', $event);

        $registrations = $event->registrations()
            ->with(['user:id,name,email', 'certificate'])
            ->where('status', '!=', RegistrationStatus::Cancelled->value)
            ->orderByRaw("CASE WHEN status = 'confirmed' AND attended_at IS NOT NULL THEN 0 WHEN status = 'confirmed' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get();

        $eligibleCount = $registrations->filter(fn (Registration $r) => $this->service->isEligible($r))->count();
        $issuedCount = $registrations->filter(fn (Registration $r) => $r->certificate !== null)->count();
        $pendingIssueCount = $registrations->filter(fn (Registration $r) => $this->service->isEligible($r) && $r->certificate === null)->count();

        return view('certificates.event', compact('event', 'registrations', 'eligibleCount', 'issuedCount', 'pendingIssueCount'));
    }

    /** Preview certificate before issuing (Organizer owner only). */
    public function preview(CulturalEvent $event, Registration $registration): View
    {
        $this->authorize('issueForEvent', $event);
        abort_unless($registration->cultural_event_id === $event->id, 404);
        abort_unless($this->service->isEligible($registration), 422, 'Only confirmed attendees are eligible for a certificate.');

        $registration->loadMissing(['user', 'certificate']);

        $previewCert = $registration->certificate ?? (new Certificate)->forceFill([
            'certificate_number' => 'PREVIEW-' . str_pad((string) $event->id, 4, '0', STR_PAD_LEFT) . '-XXXXXX',
            'student_name' => $registration->user->name,
            'event_name' => $event->event_name,
            'event_date' => $event->event_date,
            'organizer_name' => $event->organizer_name,
            'issued_at' => now(),
            'status' => Certificate::STATUS_VALID,
        ]);

        return view('certificates.preview', [
            'certificate' => $previewCert,
            'event' => $event,
            'registration' => $registration,
            'isPreview' => $registration->certificate === null,
            'institutionName' => config('events.institution_name', config('app.name')),
            'institutionSubtitle' => config('events.institution_subtitle', 'Office of Student & Cultural Affairs'),
            'verifyUrl' => route('certificates.verify', ['number' => $previewCert->certificate_number]),
        ]);
    }

    /** Issue individual certificate. */
    public function issue(Request $request, CulturalEvent $event, Registration $registration): RedirectResponse
    {
        $this->authorize('issueForEvent', $event);
        abort_unless($registration->cultural_event_id === $event->id, 404);

        try {
            $cert = $this->service->issueForRegistration($registration, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Certificate {$cert->certificate_number} was issued to {$cert->student_name}.");
    }

    /** Bulk issue certificates for all eligible unissued attendees of an event. */
    public function issueBulk(Request $request, CulturalEvent $event): RedirectResponse
    {
        $this->authorize('issueForEvent', $event);

        $result = $this->service->issueBulkForEvent($event, $request->user());

        if ($result['issued'] === 0) {
            return back()->with('error', $result['skipped'] > 0
                ? 'All eligible attendees already have certificates.'
                : 'No eligible attendees found. Only confirmed participants with recorded attendance can receive certificates.');
        }

        return back()->with('success', "Issued {$result['issued']} " . str('certificate')->plural($result['issued']) . ($result['skipped'] > 0 ? " ({$result['skipped']} already issued)." : '.'));
    }

    /** Reissue an existing valid certificate. */
    public function reissue(Request $request, Certificate $certificate): RedirectResponse
    {
        $this->authorize('reissue', $certificate);

        try {
            $this->service->reissue($certificate, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Certificate {$certificate->certificate_number} was reissued.");
    }

    /** Student: list own issued certificates. */
    public function studentIndex(Request $request): View
    {
        $certificates = $request->user()
            ->certificates()
            ->with(['event:id,event_name,category,venue,event_date'])
            ->latest('issued_at')
            ->paginate(12);

        return view('certificates.student-index', compact('certificates'));
    }

    /** Admin: view, search, filter all certificates and stats. */
    public function adminIndex(Request $request): View
    {
        $certificates = Certificate::query()
            ->with(['event:id,event_name,category,event_date', 'user:id,name,email', 'issuer:id,name', 'revoker:id,name'])
            ->search($request->query('search'))
            ->when(filled($request->query('event_id')), fn ($q) => $q->where('cultural_event_id', (int) $request->query('event_id')))
            ->when(in_array($request->query('status'), [Certificate::STATUS_VALID, Certificate::STATUS_REVOKED], true), fn ($q) => $q->where('status', $request->query('status')))
            ->latest('issued_at')
            ->paginate(15)
            ->withQueryString();

        $rawStats = Certificate::query()
            ->selectRaw("COUNT(*) AS total,
                SUM(CASE WHEN status = 'valid' THEN 1 ELSE 0 END) AS valid,
                SUM(CASE WHEN status = 'revoked' THEN 1 ELSE 0 END) AS revoked,
                COUNT(DISTINCT cultural_event_id) AS events_count")
            ->toBase()
            ->first();

        $stats = [
            'total' => (int) ($rawStats->total ?? 0),
            'valid' => (int) ($rawStats->valid ?? 0),
            'revoked' => (int) ($rawStats->revoked ?? 0),
            'events' => (int) ($rawStats->events_count ?? 0),
        ];

        $events = CulturalEvent::query()->orderBy('event_name')->get(['id', 'event_name']);

        return view('certificates.admin-index', compact('certificates', 'stats', 'events'));
    }

    /** Admin: revoke a certificate with a required reason. */
    public function revoke(Request $request, Certificate $certificate): RedirectResponse
    {
        $this->authorize('revoke', $certificate);

        $data = $request->validate([
            'revocation_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'revocation_reason.required' => 'Please provide a reason for revoking this certificate.',
        ]);

        try {
            $this->service->revoke($certificate, $request->user(), $data['revocation_reason']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Certificate {$certificate->certificate_number} has been revoked.");
    }

    /** Shared certificate detail view (Admin, event Organizer, or owning Student). */
    public function show(Certificate $certificate): View
    {
        $this->authorize('view', $certificate);
        $certificate->load(['event', 'user', 'issuer', 'revoker']);

        return view('certificates.show', [
            'certificate' => $certificate,
            'institutionName' => config('events.institution_name', config('app.name')),
            'institutionSubtitle' => config('events.institution_subtitle', 'Office of Student & Cultural Affairs'),
            'verifyUrl' => route('certificates.verify', ['number' => $certificate->certificate_number]),
        ]);
    }

    /** Download certificate PDF (A4 landscape). */
    public function download(Request $request, Certificate $certificate)
    {
        $this->authorize('download', $certificate);

        $pdf = $this->service->renderPdf($certificate);
        $filename = 'certificate-' . str($certificate->certificate_number)->slug() . '.pdf';

        ActivityLogger::log(
            'certificate.downloaded',
            'certificates',
            "Downloaded certificate {$certificate->certificate_number} ({$certificate->event_name}).",
            $certificate,
            $request->user()
        );

        return $pdf->download($filename);
    }

    /** Public/portal verification page. */
    public function verify(Request $request, ?string $number = null): View
    {
        $queryNumber = trim((string) ($number ?? $request->query('number', '')));
        $certificate = $queryNumber !== '' ? $this->service->verify($queryNumber) : null;

        return view('certificates.verify', [
            'queryNumber' => $queryNumber,
            'certificate' => $certificate,
            'searched' => $queryNumber !== '',
            'institutionName' => config('events.institution_name', config('app.name')),
        ]);
    }
}
