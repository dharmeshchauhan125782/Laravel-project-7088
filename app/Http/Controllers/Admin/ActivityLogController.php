<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = $this->filteredQuery($request)
            ->with('user:id,name,email,role')
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $summary = [
            'total' => ActivityLog::count(),
            'today' => ActivityLog::whereDate('created_at', now()->toDateString())->count(),
            'logins_today' => ActivityLog::where('action', 'auth.login')->whereDate('created_at', now()->toDateString())->count(),
            'event_actions' => ActivityLog::where('module', 'events')->count(),
        ];

        $actions = ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');
        $users = User::query()->orderBy('name')->get(['id', 'name', 'role']);
        $modules = ActivityLog::MODULES;
        $roles = Role::cases();

        return view('admin.activity-logs.index', compact('logs', 'summary', 'actions', 'users', 'modules', 'roles'));
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filteredQuery($request)->latest('created_at')->orderByDesc('id')->cursor();
        $filename = 'activity-logs-' . now()->format('Ymd-His') . '.csv';

        // Protect against spreadsheet formula injection.
        $safe = fn (?string $v) => $v !== null && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Timestamp', 'User', 'Role', 'Module', 'Action', 'Description', 'Subject Type', 'Subject ID', 'IP Address']);
            foreach ($rows as $log) {
                fputcsv($out, [
                    $log->id,
                    $log->created_at?->format('Y-m-d H:i:s'),
                    $safe($log->user_name ?? 'System'),
                    $log->user_role,
                    $log->module,
                    $log->action,
                    $safe($log->description),
                    $log->subject_type,
                    $log->subject_id,
                    $log->ip_address,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredQuery(Request $request)
    {
        return ActivityLog::query()
            ->search($request->query('search'))
            ->userId($request->query('user_id'))
            ->role($request->query('role'))
            ->action($request->query('action'))
            ->module($request->query('module'))
            ->dateRange($request->query('from'), $request->query('to'));
    }
}
