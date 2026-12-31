@extends('layouts.app')

@section('title', 'Edit Event')

@section('content')
<div class="page-head">
    <div>
        <h1>Edit Event</h1>
        <p>{{ $event->event_name }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('events.show', $event) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>View Event</a>
    </div>
</div>

<form method="POST" action="{{ route('events.update', $event) }}" enctype="multipart/form-data" class="panel" novalidate>
    <div class="panel-head">
        <h2><i class="bi bi-pencil-square text-primary me-2"></i>Update Event Details</h2>
        <span class="status-badge {{ $event->approval_class }}">{{ $event->approval_status->label() }}</span>
    </div>
    <div class="panel-body">
        @csrf
        @method('PUT')
        @include('events._form')
    </div>
    <div class="panel-head border-top border-bottom-0 justify-content-end gap-2">
        <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update Event</button>
    </div>
</form>
@endsection
