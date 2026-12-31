@extends('layouts.app')

@section('title', 'Activity Logs')

@section('content')
<div class="page-head">
    <div>
        <h1>Activity Logs &amp; Audit Trail</h1>
        <p>Read-only security audit log of system actions across Admins, Organizers, and Students.</p>
    </div>
    <a href="{{ route('activity-logs.export', request()->query()) }}" class="btn btn-outline-primary">
        <i class="bi bi-filetype-csv me-1"></i>Export CSV
    </a>
</div>

@include('partials.stats', ['cols' => 'col-6 col-lg-3', 'cards' => [
    ['Total activities', $summary['total'], 'shield-check', 'primary', null],
    ["Today's activities", $summary['today'], 'clock-history', 'success', route('activity-logs.index', ['from' => now()->toDateString(), 'to' => now()->toDateString()])],
    ['Logins today', $summary['logins_today'], 'box-arrow-in-right', 'accent', route('activity-logs.index', ['action' => 'auth.login', 'from' => now()->toDateString()])],
    ['Event actions', $summary['event_actions'], 'calendar-event', 'primary', route('activity-logs.index', ['module' => 'events'])],
]])

<form method="GET" class="panel panel-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3">
            <label for="search" class="form-label mb-1">Search</label>
            <input type="search" id="search" name="search" class="form-control" placeholder="Description, user, action" value="{{ request('search') }}">
        </div>
        <div class="col-6 col-lg-2">
            <label for="user_id" class="form-label mb-1">User</label>
            <select id="user_id" name="user_id" class="form-select">
                <option value="">All users</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((int) request('user_id') === $u->id)>{{ $u->name }} ({{ $u->role->label() }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label for="role" class="form-label mb-1">Role</label>
            <select id="role" name="role" class="form-select">
                <option value="">All roles</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label for="module" class="form-label mb-1">Module</label>
            <select id="module" name="module" class="form-select">
                <option value="">All modules</option>
                @foreach ($modules as $key => $label)
                    <option value="{{ $key }}" @selected(request('module') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-3">
            <label for="action" class="form-label mb-1">Action type</label>
            <select id="action" name="action" class="form-select">
                <option value="">All actions</option>
                @foreach ($actions as $act)
                    <option value="{{ $act }}" @selected(request('action') === $act)>{{ $act }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label for="from" class="form-label mb-1">From date</label>
            <input type="date" id="from" name="from" class="form-control" value="{{ request('from') }}">
        </div>
        <div class="col-6 col-lg-2">
            <label for="to" class="form-label mb-1">To date</label>
            <input type="date" id="to" name="to" class="form-control" value="{{ request('to') }}">
        </div>
        <div class="col-12 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Apply Filters</button>
            <a href="{{ route('activity-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="panel">
    <div class="panel-head">
        <h2>Audit Trail Records</h2>
        <span class="small text-muted">{{ $logs->total() }} {{ Str::plural('record', $logs->total()) }} · Read-only</span>
    </div>
    @if ($logs->isEmpty())
        <div class="empty"><i class="bi bi-shield-check"></i><p class="mt-2 mb-0">No activity logs match your filters.</p></div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Module</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>Record</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td class="text-nowrap small">
                            <div class="fw-semibold">{{ $log->created_at?->format('d M Y') }}</div>
                            <div class="text-muted">{{ $log->created_at?->format('h:i:s A') }}</div>
                        </td>
                        <td class="fw-semibold">{{ $log->user_name ?? 'System' }}</td>
                        <td><span class="role-pill {{ $log->role_badge_class }}">{{ ucfirst($log->user_role) }}</span></td>
                        <td><span class="module-chip">{{ $log->module_label }}</span></td>
                        <td><span class="action-chip">{{ $log->action }}</span></td>
                        <td style="min-width:240px">{{ $log->description }}</td>
                        <td class="small text-muted text-nowrap">
                            @if ($log->subject_type && $log->subject_id)
                                {{ $log->subject_type }} #{{ $log->subject_id }}
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="panel-body d-flex justify-content-center">{{ $logs->links('pagination::bootstrap-5') }}</div>
        @endif
    @endif
</div>
@endsection
