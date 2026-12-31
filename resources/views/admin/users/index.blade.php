@extends('layouts.app')

@section('title', 'Users & Roles')

@section('content')
<div class="page-head">
    <div>
        <h1>Users &amp; Roles</h1>
        <p>Students sign up themselves. Promote trusted users to Organizer or Admin here.</p>
    </div>
</div>

@php
    $roleMeta = [
        'admin' => ['shield-lock-fill', 'primary'],
        'organizer' => ['person-badge-fill', 'secondary'],
        'student' => ['mortarboard-fill', 'accent'],
    ];
@endphp

<div class="row g-3 mb-4">
    @foreach ($roles as $role)
        @php [$icon, $tone] = $roleMeta[$role->value] ?? ['person-fill', 'primary']; @endphp
        <div class="col-12 col-sm-4">
            <a href="{{ route('users.index', ['role' => $role->value]) }}" class="stat tone-{{ $tone }}">
                <div class="stat-icon"><i class="bi bi-{{ $icon }}"></i></div>
                <div class="stat-body">
                    <div class="num">{{ $counts[$role->value] ?? 0 }}</div>
                    <div class="label">{{ Str::plural($role->label()) }}</div>
                </div>
                <i class="bi bi-arrow-up-right stat-arrow"></i>
            </a>
        </div>
    @endforeach
</div>

<form method="GET" class="panel panel-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-6">
            <label for="search" class="form-label">Search users</label>
            <input type="search" id="search" name="search" class="form-control" placeholder="Search by name or email address" value="{{ request('search') }}">
        </div>
        <div class="col-6 col-md-3">
            <label for="role" class="form-label">Role</label>
            <select id="role" name="role" class="form-select">
                <option value="">All roles</option>
                @foreach ($roles as $role)<option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="panel">
    <div class="panel-head">
        <h2>Directory</h2>
        <span class="small text-muted">{{ $users->total() }} {{ Str::plural('user', $users->total()) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>User</th><th>Email</th><th>Joined</th><th>Role Assignment</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar avatar-{{ $u->role->value }}">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                            <div>
                                <span class="fw-semibold">{{ $u->name }}</span>
                                @if ($u->id === auth()->id()) <span class="module-chip ms-1">You</span> @endif
                            </div>
                        </div>
                    </td>
                    <td class="text-muted">{{ $u->email }}</td>
                    <td class="text-nowrap text-muted">{{ $u->created_at->format('d M Y') }}</td>
                    <td style="min-width:220px">
                        @if ($u->id === auth()->id())
                            <span class="role-pill {{ $u->role->badgeClass() }}">{{ $u->role->label() }}</span>
                        @else
                            <form method="POST" action="{{ route('users.update', $u) }}" class="d-flex gap-2">
                                @csrf @method('PATCH')
                                <select name="role" class="form-select form-select-sm" aria-label="Role for {{ $u->name }}">
                                    @foreach ($roles as $role)<option value="{{ $role->value }}" @selected($u->role === $role)>{{ $role->label() }}</option>@endforeach
                                </select>
                                <button class="btn btn-sm btn-primary text-nowrap">Save</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-5"><i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>No users match your filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())<div class="panel-body d-flex justify-content-center">{{ $users->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
