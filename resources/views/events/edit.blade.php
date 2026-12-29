@extends('layouts.app')

@section('title', 'Edit Event')

@section('content')
<div class="page-head">
    <div>
        <h1>Edit event</h1>
        <p>{{ $event->event_name }}</p>
    </div>
</div>

<form method="POST" action="{{ route('events.update', $event) }}" class="panel panel-body" novalidate>
    @csrf
    @method('PUT')
    @include('events._form')
    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update event</button>
        <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
@endsection
