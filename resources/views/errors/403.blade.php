@extends('layouts.app')

@section('title', 'Access denied')

@section('content')
<div class="panel empty">
    <i class="bi bi-shield-lock"></i>
    <h1 class="h3 mt-2">Access denied</h1>
    <p>
        @if (! empty($exception) && $exception->getMessage())
            {{ $exception->getMessage() }}
        @else
            You do not have permission to view this page.
        @endif
    </p>
    <a href="{{ url(\App\Enums\Role::tryFrom((string) request()->segment(1)) ? request()->segment(1) . '/dashboard' : 'browse/events') }}" class="btn btn-primary">Back to dashboard</a>
</div>
@endsection
