@extends('layouts.app')

@section('title', 'Create Event')

@section('content')
<div class="page-head">
    <div>
        <h1>Create Event</h1>
        <p>Fields marked <span class="text-danger">*</span> are required.
            @unless (auth()->user()->isAdmin()) New events stay hidden from students until approved on the Approvals page. @endunless</p>
    </div>
    <a href="{{ route('events.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Events</a>
</div>

<form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data" class="panel" novalidate>
    <div class="panel-head">
        <h2><i class="bi bi-plus-circle-fill text-primary me-2"></i>Event Details</h2>
    </div>
    <div class="panel-body">
        @csrf
        @include('events._form')
    </div>
    <div class="panel-head border-top border-bottom-0 justify-content-end gap-2">
        <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Event</button>
    </div>
</form>
@endsection
