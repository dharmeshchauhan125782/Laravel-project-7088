@extends('layouts.app')

@section('title', 'Too many requests')

@section('content')
<div class="panel empty">
    <i class="bi bi-speedometer"></i>
    <h1 class="h3 mt-2">Too many requests</h1>
    <p>Please slow down and try again in a minute.</p>
    <a href="{{ url(\App\Enums\Role::tryFrom((string) request()->segment(1)) ? request()->segment(1) . '/dashboard' : 'browse/events') }}" class="btn btn-primary">Back to dashboard</a>
</div>
@endsection
