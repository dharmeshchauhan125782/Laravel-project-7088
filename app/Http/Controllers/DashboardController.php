<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\RegistrationStatus;
use App\Models\ActivityLog;
use App\Models\Certificate;
use App\Models\CulturalEvent;
use App\Models\EventFeedback;
use App\Models\Registration;
use App\Models\User;
use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Original four stat cards, now scoped to what this user may see.
        $scope = $user->isStudent() ? CulturalEvent::query()->approved() : CulturalEvent::query()->manageableBy($user);
        $byStatus = (clone $scope)->selectRaw('status, COUNT(*) AS c')->groupBy('status')->pluck('c', 'status');

        $stats = [
            'total'     => (int) $byStatus->sum(),
            'upcoming'  => (int) ($byStatus['Upcoming'] ?? 0),
            'completed' => (int) ($byStatus['Completed'] ?? 0),
            'cancelled' => (int) ($byStatus['Cancelled'] ?? 0),
        ];

        $data = ['stats' => $stats];

        $data += match (true) {
            $user->isStudent() => $this->student($user),
            $user->isAdmin() => $this->admin(),
            default => $this->organizer($user),
        };

        return view('dashboard', $data);
    }

    private function student(User $user): array
    {
        $all = $user->registrations()->with('event')->latest()->get();

        $active = $all->reject(fn (Registration $r) => $r->isCancelled())
            ->filter(fn (Registration $r) => $r->event->ends_at->isFuture() && $r->event->status !== 'Cancelled')
            ->sortBy(fn (Registration $r) => $r->event->starts_at)->values();

        $registeredIds = $all->reject(fn (Registration $r) => $r->isCancelled())->pluck('cultural_event_id');

        return [
            'myCounts' => [
                'total'      => $all->count(),
                'confirmed'  => $all->filter->isConfirmed()->count(),
                'waitlisted' => $all->filter->isWaitlisted()->count(),
                'attended'   => $all->filter->hasAttended()->count(),
            ],
            'upcomingCount'       => $active->count(),
            'completedCount'      => $all->reject(fn (Registration $r) => $r->isCancelled())
                ->filter(fn (Registration $r) => $r->event->isCompleted())->count(),
            'myRegistrations'     => $active->take(5),
            'tickets'             => $active->filter->isConfirmed()->values(),
            'recentRegistrations' => $all->take(5),
            'myCertificatesList'  => $user->certificates()->where('status', Certificate::STATUS_VALID)
                ->latest('issued_at')->take(4)->get(),
            'openEvents'          => CulturalEvent::approved()->withSeatCounts()
                ->where('status', 'Upcoming')->where('event_date', '>=', now()->toDateString())
                ->whereNotIn('id', $registeredIds)
                ->orderBy('event_date')->orderBy('start_time')->get()
                ->filter(fn (CulturalEvent $e) => $e->isRegistrationOpen())->take(6)->values(),
            'certificateCount'    => $user->certificates()->where('status', Certificate::STATUS_VALID)->count(),
            'feedbackCount'       => $user->feedback()->count(),
        ];
    }

    private function admin(): array
    {
        $roles = User::selectRaw('role, COUNT(*) AS c')->groupBy('role')->toBase()->pluck('c', 'role');
        $approvals = CulturalEvent::selectRaw('approval_status, COUNT(*) AS c')->groupBy('approval_status')
            ->toBase()->pluck('c', 'approval_status');

        $days = collect(range(13, 0))->map(fn (int $offset) => now()->subDays($offset)->toDateString());
        $startDate = $days->first();

        $regsByDay = Registration::query()
            ->whereDate('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) AS d, COUNT(*) AS c')
            ->groupBy('d')->toBase()->pluck('c', 'd');

        $checkinsByDay = Registration::query()
            ->whereNotNull('attended_at')
            ->whereDate('attended_at', '>=', $startDate)
            ->selectRaw('DATE(attended_at) AS d, COUNT(*) AS c')
            ->groupBy('d')->toBase()->pluck('c', 'd');

        return [
            'people' => [
                'organizers' => (int) ($roles[Role::Organizer->value] ?? 0),
                'students'   => (int) ($roles[Role::Student->value] ?? 0),
            ],
            'totalUsers' => (int) $roles->sum(),
            'approvalTotals' => [
                'approved' => (int) ($approvals[ApprovalStatus::Approved->value] ?? 0),
                'pending'  => (int) ($approvals[ApprovalStatus::Pending->value] ?? 0),
                'rejected' => (int) ($approvals[ApprovalStatus::Rejected->value] ?? 0),
            ],
            'registrationTotals' => $this->registrationTotals(CulturalEvent::query()),
            'categories'         => CulturalEvent::selectRaw('category, COUNT(*) AS c')->groupBy('category')
                ->orderByDesc('c')->toBase()->pluck('c', 'category'),
            'regTrend' => [
                'labels'    => $days->map(fn (string $d) => \Illuminate\Support\Carbon::parse($d)->format('d M'))->values(),
                'registered'=> $days->map(fn (string $d) => (int) ($regsByDay[$d] ?? 0))->values(),
                'attended'  => $days->map(fn (string $d) => (int) ($checkinsByDay[$d] ?? 0))->values(),
            ],
            'pendingEventsList'  => CulturalEvent::with('organizer')
                ->where('approval_status', ApprovalStatus::Pending->value)
                ->latest()->take(5)->get(),
            'upcomingEventsList' => CulturalEvent::with('organizer')->withSeatCounts()
                ->where('status', 'Upcoming')->where('event_date', '>=', now()->toDateString())
                ->orderBy('event_date')->orderBy('start_time')->take(5)->get(),
            'recentEvents'       => CulturalEvent::with('organizer')->withSeatCounts()->latest('updated_at')->take(6)->get(),
            'recentUsers'        => User::latest()->orderByDesc('id')->take(5)->get(),
            'missingPosters'     => CulturalEvent::query()->posterFilter('missing')->count(),
            'certificateCount'   => Certificate::where('status', Certificate::STATUS_VALID)->count(),
            'feedbackSummary'    => [
                'count' => EventFeedback::count(),
                'avg'   => round((float) (EventFeedback::avg('overall_rating') ?? 0), 1),
            ],
            'activitySummary'    => [
                'total'       => ActivityLog::count(),
                'today'       => ActivityLog::whereDate('created_at', now()->toDateString())->count(),
                'logins'      => ActivityLog::where('action', 'auth.login')->latest()->take(5)->get(),
                'recent'      => ActivityLog::latest('created_at')->orderByDesc('id')->take(6)->get(),
                'event_edits' => ActivityLog::where('module', 'events')->latest('created_at')->take(4)->get(),
            ],
        ];
    }

    private function organizer(User $user): array
    {
        $mine = CulturalEvent::query()->manageableBy($user);
        $approval = (clone $mine)->selectRaw('approval_status, COUNT(*) AS c')->groupBy('approval_status')
            ->toBase()->pluck('c', 'approval_status');

        $eventIds = (clone $mine)->select('id');
        $chartEvents = (clone $mine)->approved()->withSeatCounts()
            ->orderByDesc('event_date')->take(6)->get()->reverse()->values();

        return [
            'approvalCounts' => [
                'pending'  => (int) ($approval[ApprovalStatus::Pending->value] ?? 0),
                'approved' => (int) ($approval[ApprovalStatus::Approved->value] ?? 0),
                'rejected' => (int) ($approval[ApprovalStatus::Rejected->value] ?? 0),
            ],
            'registrationTotals'  => $this->registrationTotals($mine),
            'recentEvents'        => (clone $mine)->withSeatCounts()->latest()->orderByDesc('id')->take(6)->get(),
            'upcomingEvents'      => (clone $mine)->withSeatCounts()
                ->where('status', 'Upcoming')->where('event_date', '>=', now()->toDateString())
                ->orderBy('event_date')->orderBy('start_time')->take(5)->get(),
            'recentRegistrations' => Registration::with(['user', 'event'])
                ->whereIn('cultural_event_id', (clone $mine)->select('id'))
                ->latest()->take(6)->get(),
            'performanceChart' => [
                'labels'     => $chartEvents->map(fn (CulturalEvent $e) => \Illuminate\Support\Str::limit($e->event_name, 16))->values(),
                'registered' => $chartEvents->pluck('confirmed_count')->map('intval')->values(),
                'attended'   => $chartEvents->pluck('attended_count')->map('intval')->values(),
                'capacity'   => $chartEvents->pluck('capacity')->map('intval')->values(),
            ],
            'myEvents'            => (clone $mine)->orderByDesc('event_date')->get(['id', 'event_name', 'event_date']),
            'certificateCount'    => Certificate::whereIn('cultural_event_id', $eventIds)->where('status', Certificate::STATUS_VALID)->count(),
            'feedbackAvg'         => round((float) (EventFeedback::visible()->whereIn('cultural_event_id', $eventIds)->avg('overall_rating') ?? 0), 1),
            'feedbackCount'       => EventFeedback::visible()->whereIn('cultural_event_id', $eventIds)->count(),
        ];
    }

    private function registrationTotals($events): array
    {
        $row = Registration::query()
            ->whereIn('cultural_event_id', (clone $events)->select('id'))
            ->selectRaw("COUNT(*) AS total,
                         SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed,
                         SUM(CASE WHEN status = 'waitlisted' THEN 1 ELSE 0 END) AS waitlisted,
                         SUM(CASE WHEN attended_at IS NOT NULL THEN 1 ELSE 0 END) AS attended")
            ->toBase()->first();

        return array_map('intval', (array) $row);
    }
}
