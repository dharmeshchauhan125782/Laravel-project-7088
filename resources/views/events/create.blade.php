@extends('layouts.app')

@section('title', 'Add Event')

@section('content')
<div class="page-head">
    <div>
        <h1>Add event</h1>
        <p>Fields marked * are required.
            @unless (auth()->user()->isAdmin()) New events are reviewed by an admin before students can see them. @endunless</p>
    </div>
</div>

<form method="POST" action="{{ route('events.store') }}" class="panel panel-body" novalidate>
    @csrf
    @include('events._form')
    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save event</button>
        <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
@endsection
