<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\RegistrationStatus;
use App\Models\CulturalEvent;
use App\Models\Registration;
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

        if ($user->isStudent()) {
            $mine = $user->registrations()->with('event')
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value]);

            $data['myRegistrations'] = (clone $mine)->get()
                ->filter(fn (Registration $r) => $r->event->ends_at->isFuture())
                ->sortBy(fn (Registration $r) => $r->event->starts_at)->values()->take(5);

            $data['myCounts'] = [
                'confirmed'  => $user->registrations()->where('status', RegistrationStatus::Confirmed->value)->count(),
                'waitlisted' => $user->registrations()->where('status', RegistrationStatus::Waitlisted->value)->count(),
                'attended'   => $user->registrations()->whereNotNull('attended_at')->count(),
            ];

            $registeredIds = $user->registrations()->where('status', '!=', RegistrationStatus::Cancelled->value)->pluck('cultural_event_id');
            $data['openEvents'] = CulturalEvent::approved()->withSeatCounts()
                ->where('status', 'Upcoming')->where('event_date', '>=', now()->toDateString())
                ->whereNotIn('id', $registeredIds)
                ->orderBy('event_date')->orderBy('start_time')->take(5)->get()
                ->filter(fn (CulturalEvent $e) => $e->isRegistrationOpen())->values();
        } else {
            $data['recentEvents'] = (clone $scope)->withSeatCounts()->latest()->take(5)->get();

            $registrations = Registration::query()
                ->whereIn('cultural_event_id', (clone $scope)->select('id'))
                ->selectRaw("SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed,
                             SUM(CASE WHEN status = 'waitlisted' THEN 1 ELSE 0 END) AS waitlisted,
                             SUM(CASE WHEN attended_at IS NOT NULL THEN 1 ELSE 0 END) AS attended")
                ->first();
            $data['registrationTotals'] = [
                'confirmed'  => (int) $registrations->confirmed,
                'waitlisted' => (int) $registrations->waitlisted,
                'attended'   => (int) $registrations->attended,
            ];

            $data['pendingCount'] = (clone $scope)->where('approval_status', ApprovalStatus::Pending->value)->count();
            $data['rejectedCount'] = (clone $scope)->where('approval_status', ApprovalStatus::Rejected->value)->count();

            if ($user->isAdmin()) {
                $data['pendingEvents'] = CulturalEvent::where('approval_status', ApprovalStatus::Pending->value)
                    ->with('organizer')->oldest()->take(5)->get();
            }
        }

        return view('dashboard', $data);
    }
}
