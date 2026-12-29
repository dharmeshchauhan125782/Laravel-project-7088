@extends('layouts.app')

@section('title', 'All Events')

@php $user = auth()->user(); @endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $user?->isStaff() ? 'All events' : 'Events' }}</h1>
        <p>{{ $events->total() }} {{ Str::plural('event', $events->total()) }} found</p>
    </div>
    @can('create', \App\Models\CulturalEvent::class)
        <a href="{{ route('events.create') }}" class="btn btn-accent"><i class="bi bi-plus-lg me-1"></i>Add event</a>
    @endcan
</div>

<form method="GET" action="{{ route('events.index') }}" class="panel panel-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3">
            <label for="search" class="form-label mb-1">Search</label>
            <input type="search" id="search" name="search" class="form-control"
                   placeholder="Event name or venue" value="{{ request('search') }}">
        </div>
        <div class="col-6 col-lg-2">
            <label for="category" class="form-label mb-1">Category</label>
            <select id="category" name="category" class="form-select">
                <option value="">All</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label for="status" class="form-label mb-1">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        @if ($user?->isStaff())
            <div class="col-6 col-lg-2">
                <label for="approval" class="form-label mb-1">Approval</label>
                <select id="approval" name="approval" class="form-select">
                    <option value="">All</option>
                    @foreach ($approvals as $approval)
                        <option value="{{ $approval->value }}" @selected(request('approval') === $approval->value)>{{ $approval->label() }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-6 col-lg-{{ $user?->isStaff() ? '1' : '2' }}">
            <label for="date" class="form-label mb-1">Date</label>
            <input type="date" id="date" name="date" class="form-control" value="{{ request('date') }}">
        </div>
        <div class="col-12 col-lg-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i>Apply</button>
            <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
        @if ($user?->isOrganizer())
            <div class="col-12">
                <div class="form-check mt-1">
                    <input class="form-check-input" type="checkbox" name="mine" value="1" id="mine" @checked(request()->boolean('mine'))>
                    <label class="form-check-label" for="mine">Show only my events</label>
                </div>
            </div>
        @endif
    </div>
</form>

<div class="panel">
    @if ($events->isEmpty())
        <div class="empty">
            <i class="bi bi-calendar-x"></i>
            @if (request()->hasAny(['search', 'category', 'status', 'date', 'approval', 'mine']))
                <p class="mt-2 mb-3">No events match these filters. Try a different search or reset the filters.</p>
                <a href="{{ route('events.index') }}" class="btn btn-outline-primary">Reset filters</a>
            @else
                <p class="mt-2 mb-3">No events yet.@can('create', \App\Models\CulturalEvent::class) Add your first cultural event to get started.@endcan</p>
                @can('create', \App\Models\CulturalEvent::class)
                    <a href="{{ route('events.create') }}" class="btn btn-accent">Add event</a>
                @endcan
            @endif
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>ID</th><th>Event name</th><th>Category</th><th>Date</th>
                        <th>Start</th><th>Venue</th><th>Seats</th><th>Organizer</th><th>Status</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($events as $event)
                    <tr>
                        <td>{{ $event->id }}</td>
                        <td class="fw-semibold">
                            {{ $event->event_name }}
                            @unless ($event->isApproved())
                                <div><span class="status-badge {{ $event->approval_class }}">{{ $event->approval_status->label() }}</span></div>
                            @endunless
                        </td>
                        <td>{{ $event->category }}</td>
                        <td class="text-nowrap">{{ $event->event_date_label }}</td>
                        <td class="text-nowrap">{{ $event->start_time_label }}</td>
                        <td>{{ $event->venue }}</td>
                        <td style="min-width:130px">
                            @include('partials.seat-meter', ['event' => $event, 'compact' => true])
                        </td>
                        <td>{{ $event->organizer_name }}</td>
                        <td><span class="status-badge {{ $event->status_class }}">{{ $event->status }}</span></td>
                        <td class="table-actions text-end">
                            <a href="{{ route('events.show', $event) }}" class="btn btn-sm btn-outline-primary" title="View {{ $event->event_name }}">
                                <i class="bi bi-eye"></i><span class="visually-hidden">View</span></a>
                            @can('manageAttendance', $event)
                                <a href="{{ route('events.attendees', $event) }}" class="btn btn-sm btn-outline-secondary" title="Attendees of {{ $event->event_name }}">
                                    <i class="bi bi-people"></i><span class="visually-hidden">Attendees</span></a>
                            @endcan
                            @can('update', $event)
                                <a href="{{ route('events.edit', $event) }}" class="btn btn-sm btn-outline-secondary" title="Edit {{ $event->event_name }}">
                                    <i class="bi bi-pencil"></i><span class="visually-hidden">Edit</span></a>
                            @endcan
                            @can('delete', $event)
                                <button type="button" class="btn btn-sm btn-outline-danger" title="Delete {{ $event->event_name }}"
                                        data-bs-toggle="modal" data-bs-target="#deleteModal"
                                        data-name="{{ $event->event_name }}"
                                        data-action="{{ route('events.destroy', $event) }}">
                                    <i class="bi bi-trash"></i><span class="visually-hidden">Delete</span></button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @if ($events->hasPages())
            <div class="panel-body d-flex justify-content-center">
                {{ $events->links('pagination::bootstrap-5') }}
            </div>
        @endif
    @endif
</div>
@endsection
