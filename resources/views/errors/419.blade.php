@extends('layouts.app')

@section('title', 'Session expired')

@section('content')
<div class="panel empty">
    <i class="bi bi-clock-history"></i>
    <h1 class="h3 mt-2">Session expired</h1>
    <p>Your session expired. Reload the page and try again.</p>
    <a href="{{ url(\App\Enums\Role::tryFrom((string) request()->segment(1)) ? request()->segment(1) . '/dashboard' : 'browse/events') }}" class="btn btn-primary">Back to dashboard</a>
</div>
@endsection
