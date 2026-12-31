@extends('layouts.app')

@section('title', 'All Events')

@php
    $user = auth()->user();
    $defaultView = $user?->isStaff() ? 'table' : 'grid';
    $viewMode = in_array(request('view'), ['grid', 'table'], true) ? request('view') : $defaultView;
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $user?->isStaff() ? 'Event Management' : 'Browse Events' }}</h1>
        <p>
            {{ $events->total() }} {{ Str::plural('event', $events->total()) }} found
            @if ($user?->isAdmin() && $missingPosterCount > 0)
                · <a href="{{ route('events.index', ['poster' => 'missing']) }}" class="text-danger text-decoration-none fw-semibold">
                    <i class="bi bi-image-alt me-1"></i>{{ $missingPosterCount }} without poster
                </a>
            @endif
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <div class="btn-group" role="group" aria-label="View layout">
            <a href="{{ route('events.index', array_merge(request()->query(), ['view' => 'grid'])) }}"
               class="btn btn-sm {{ $viewMode === 'grid' ? 'btn-primary' : 'btn-outline-secondary' }}" title="Poster cards view">
                <i class="bi bi-grid-3x3-gap"></i><span class="d-none d-sm-inline ms-1">Cards</span>
            </a>
            <a href="{{ route('events.index', array_merge(request()->query(), ['view' => 'table'])) }}"
               class="btn btn-sm {{ $viewMode === 'table' ? 'btn-primary' : 'btn-outline-secondary' }}" title="Table view">
                <i class="bi bi-list-ul"></i><span class="d-none d-sm-inline ms-1">Table</span>
            </a>
        </div>
        @auth
            <a href="{{ route('calendar.index') }}" class="btn btn-outline-primary"><i class="bi bi-calendar3 me-1"></i>Calendar</a>
        @endauth
        @can('create', \App\Models\CulturalEvent::class)
            <a href="{{ route('events.create') }}" class="btn btn-accent"><i class="bi bi-plus-lg me-1"></i>Add event</a>
        @endcan
    </div>
</div>

<form method="GET" action="{{ route('events.index') }}" class="panel panel-body mb-3">
    <input type="hidden" name="view" value="{{ $viewMode }}">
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
        @if ($user?->isAdmin())
            <div class="col-6 col-lg-2">
                <label for="poster" class="form-label mb-1">Poster</label>
                <select id="poster" name="poster" class="form-select">
                    <option value="">All events</option>
                    <option value="with" @selected(request('poster') === 'with')>With poster</option>
                    <option value="missing" @selected(request('poster') === 'missing')>Missing poster</option>
                </select>
            </div>
        @endif
        <div class="col-6 col-lg-2">
            <label for="date" class="form-label mb-1">Date</label>
            <input type="date" id="date" name="date" class="form-control" value="{{ request('date') }}">
        </div>
        <div class="col-12 col-lg-auto d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i>Apply</button>
            <a href="{{ route('events.index', ['view' => $viewMode]) }}" class="btn btn-outline-secondary">Reset</a>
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

@if ($events->isEmpty())
    <div class="panel">
        <div class="empty">
            <i class="bi bi-calendar-x"></i>
            @if (request()->hasAny(['search', 'category', 'status', 'date', 'approval', 'mine', 'poster']))
                <p class="mt-2 mb-3">No events match these filters. Try a different search or reset the filters.</p>
                <a href="{{ route('events.index', ['view' => $viewMode]) }}" class="btn btn-outline-primary">Reset filters</a>
            @else
                <p class="mt-2 mb-3">No events yet.@can('create', \App\Models\CulturalEvent::class) Add your first cultural event to get started.@endcan</p>
                @can('create', \App\Models\CulturalEvent::class)
                    <a href="{{ route('events.create') }}" class="btn btn-accent">Add event</a>
                @endcan
            @endif
        </div>
    </div>
@elseif ($viewMode === 'grid')
    <div class="row g-3">
        @foreach ($events as $event)
            <div class="col-12 col-md-6 col-xl-4">
                <article class="poster-card">
                    <a href="{{ route('events.show', $event) }}" class="poster-card-media text-decoration-none">
                        @if ($event->hasPoster())
                            <img src="{{ $event->poster_url }}" alt="Poster for {{ $event->event_name }}" loading="lazy">
                        @else
                            <div class="poster-card-placeholder">
                                <i class="bi bi-stars"></i>
                                <span class="small fw-semibold">{{ $event->category }}</span>
                            </div>
                        @endif
                        <span class="poster-overlay-badge">{{ $event->category }}</span>
                    </a>
                    <div class="poster-card-body">
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <span class="status-badge {{ $event->status_class }}">{{ $event->status }}</span>
                            @unless ($event->isApproved())
                                <span class="status-badge {{ $event->approval_class }}">{{ $event->approval_status->label() }}</span>
                            @endunless
                            @if ($user?->isAdmin() && ! $event->hasPoster())
                                <span class="status-badge reg-missed"><i class="bi bi-image me-1"></i>No poster</span>
                            @endif
                        </div>
                        <h2 class="h5 fw-bold mb-1">
                            <a href="{{ route('events.show', $event) }}" class="text-decoration-none text-body">{{ $event->event_name }}</a>
                        </h2>
                        <div class="small text-muted mb-2">
                            <div><i class="bi bi-calendar-event me-1"></i>{{ $event->event_date_label }} · {{ $event->start_time_label }}</div>
                            <div><i class="bi bi-geo-alt me-1"></i>{{ $event->venue }}</div>
                        </div>
                        <div class="mt-auto pt-2">
                            @include('partials.seat-meter', ['event' => $event, 'compact' => true])
                            <div class="d-flex gap-2 mt-3">
                                <a href="{{ route('events.show', $event) }}" class="btn btn-sm btn-primary flex-fill">View details</a>
                                @can('update', $event)
                                    <a href="{{ route('events.edit', $event) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @endcan
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
    @if ($events->hasPages())
        <div class="d-flex justify-content-center mt-4">{{ $events->links('pagination::bootstrap-5') }}</div>
    @endif
@else
    <div class="panel">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Poster</th><th>Event name</th><th>Category</th><th>Date</th>
                        <th>Venue</th><th>Seats</th><th>Organizer</th><th>Status</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($events as $event)
                    <tr>
                        <td>
                            @if ($event->hasPoster())
                                <a href="{{ route('events.show', $event) }}" title="View poster">
                                    <img src="{{ $event->poster_url }}" alt="{{ $event->event_name }}" class="poster-thumb" loading="lazy">
                                </a>
                            @else
                                <span class="poster-thumb-empty" title="No poster uploaded"><i class="bi bi-image"></i></span>
                            @endif
                        </td>
                        <td class="fw-semibold">
                            <a href="{{ route('events.show', $event) }}" class="text-decoration-none text-body">{{ $event->event_name }}</a>
                            @unless ($event->isApproved())
                                <div><span class="status-badge {{ $event->approval_class }}">{{ $event->approval_status->label() }}</span></div>
                            @endunless
                            @if ($user?->isAdmin() && ! $event->hasPoster())
                                <div class="small text-danger mt-1"><i class="bi bi-exclamation-circle me-1"></i>Missing poster</div>
                            @endif
                        </td>
                        <td>{{ $event->category }}</td>
                        <td class="text-nowrap">
                            <div>{{ $event->event_date_label }}</div>
                            <div class="small text-muted">{{ $event->start_time_label }}</div>
                        </td>
                        <td>{{ $event->venue }}</td>
                        <td style="min-width:130px">
                            @include('partials.seat-meter', ['event' => $event, 'compact' => true])
                        </td>
                        <td>{{ $event->organizer_name }}</td>
                        <td><span class="status-badge {{ $event->status_class }}">{{ $event->status }}</span></td>
                        <td class="table-actions text-end">
                            @can('review', $event)
                                @unless ($event->isApproved())
                                    <form method="POST" action="{{ route('events.approve', $event) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success" title="Approve {{ $event->event_name }}">
                                            <i class="bi bi-check-lg"></i><span class="visually-hidden">Approve</span></button>
                                    </form>
                                @endunless
                            @endcan
                            <a href="{{ route('events.show', $event) }}" class="btn btn-sm btn-outline-primary" title="View {{ $event->event_name }}">
                                <i class="bi bi-eye"></i><span class="visually-hidden">View</span></a>
                            @can('manageAttendance', $event)
                                <a href="{{ route('events.attendees', $event) }}" class="btn btn-sm btn-outline-secondary" title="Attendees of {{ $event->event_name }}">
                                    <i class="bi bi-people"></i><span class="visually-hidden">Attendees</span></a>
                            @endcan
                            @can('issueForEvent', $event)
                                <a href="{{ route('events.certificates', $event) }}" class="btn btn-sm btn-outline-secondary" title="Certificates for {{ $event->event_name }}">
                                    <i class="bi bi-award"></i><span class="visually-hidden">Certificates</span></a>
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
    </div>
@endif
@endsection
