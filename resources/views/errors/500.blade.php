@extends('layouts.app')

@section('title', 'Something went wrong')

@section('content')
<div class="panel empty">
    <i class="bi bi-exclamation-octagon"></i>
    <h1 class="h3 mt-2">Something went wrong</h1>
    <p>An unexpected error occurred. Please try again; if it keeps happening, contact an administrator.</p>
    <a href="{{ url(\App\Enums\Role::tryFrom((string) request()->segment(1)) ? request()->segment(1) . '/dashboard' : 'browse/events') }}" class="btn btn-primary">Back to dashboard</a>
</div>
@endsection
