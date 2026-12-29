@extends('layouts.app')

@section('title', 'Users')

@section('content')
<div class="page-head">
    <div>
        <h1>Users &amp; roles</h1>
        <p>Students sign up themselves. Promote trusted users to Organizer or Admin here.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach ($roles as $role)
        <div class="col-4"><div class="stat s-mini"><div class="num">{{ $counts[$role->value] ?? 0 }}</div><div class="label">{{ Str::plural($role->label()) }}</div></div></div>
    @endforeach
</div>

<form method="GET" class="panel panel-body mb-3">
    <div class="row g-2">
        <div class="col-12 col-md-6">
            <label for="search" class="visually-hidden">Search</label>
            <input type="search" id="search" name="search" class="form-control" placeholder="Search name or email" value="{{ request('search') }}">
        </div>
        <div class="col-6 col-md-3">
            <label for="role" class="visually-hidden">Role</label>
            <select id="role" name="role" class="form-select">
                <option value="">All roles</option>
                @foreach ($roles as $role)<option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-fill">Filter</button>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="panel">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Name</th><th>Email</th><th>Joined</th><th>Role</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td class="fw-semibold">{{ $u->name }} @if ($u->id === auth()->id()) <span class="text-muted small">(you)</span> @endif</td>
                    <td>{{ $u->email }}</td>
                    <td class="text-nowrap">{{ $u->created_at->format('d M Y') }}</td>
                    <td style="min-width:210px">
                        @if ($u->id === auth()->id())
                            <span class="role-pill {{ $u->role->badgeClass() }}">{{ $u->role->label() }}</span>
                        @else
                            <form method="POST" action="{{ route('users.update', $u) }}" class="d-flex gap-2">
                                @csrf @method('PATCH')
                                <select name="role" class="form-select form-select-sm" aria-label="Role for {{ $u->name }}">
                                    @foreach ($roles as $role)<option value="{{ $role->value }}" @selected($u->role === $role)>{{ $role->label() }}</option>@endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-primary">Save</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No users match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())<div class="panel-body d-flex justify-content-center">{{ $users->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
