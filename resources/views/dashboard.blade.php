@extends('layouts.app')

@section('title', auth()->user()->role->label() . ' Dashboard')

@php $user = auth()->user(); @endphp

@section('content')
<div class="dashboard-hero dashboard-hero-{{ $user->role->value }}">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 position-relative" style="z-index:1">
        <div>
            <span class="hero-eyebrow">
                <i class="bi bi-{{ $user->isAdmin() ? 'shield-lock-fill' : ($user->isOrganizer() ? 'easel2-fill' : 'mortarboard-fill') }}"></i>
                {{ $user->role->label() }} Workspace &middot; {{ now()->format('D, d M Y') }}
            </span>
            <h1>Welcome back, {{ Str::before($user->name, ' ') }}</h1>
            <p>
                @if ($user->isAdmin())
                    Monitor platform users, cultural events, registrations, ratings, and system activity in real time.
                @elseif ($user->isOrganizer())
                    Track your events, review approval statuses, monitor registrations, and manage QR check-ins.
                @else
                    Discover upcoming campus events, manage your QR tickets, and access your earned certificates.
                @endif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('calendar.index') }}" class="btn hero-btn-glass">
                <i class="bi bi-calendar3 me-1"></i>Calendar
            </a>
            @if ($user->isStaff())
                <a href="{{ route('events.create') }}" class="btn hero-btn-light">
                    <i class="bi bi-plus-lg me-1"></i>Create Event
                </a>
            @else
                <a href="{{ route('events.index') }}" class="btn hero-btn-light">
                    <i class="bi bi-compass me-1"></i>Browse Events
                </a>
            @endif
        </div>
    </div>
</div>

@include('dashboard.' . $user->role->value)
@endsection
