@extends('layouts.app')

@section('title', 'Administrator Login')
@section('auth_page', '1')

@section('content')
<div class="auth-split auth-theme-admin">
    <section class="auth-visual" style="background-image: url('{{ asset('images/auth/admin-bg.jpg') }}')">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <a href="{{ route('events.index') }}" class="auth-visual-brand">
                <span class="brand-mark"><i class="bi bi-stars"></i></span>
                <span>Cultural Events</span>
            </a>
            <span class="auth-role-chip"><i class="bi bi-shield-lock-fill"></i>Admin Command</span>
        </div>

        <div class="auth-visual-copy my-4">
            <span class="small fw-bold text-uppercase opacity-75" style="letter-spacing:.1em">University Governance Portal</span>
            <h2>Lead every campus celebration with clarity.</h2>
            <p>Oversee users, cultural events, certificates, ratings, and system-wide audit logs from a single executive workspace.</p>
            <ul class="auth-feature-list">
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-graph-up-arrow"></i></span>
                    <span>Real-time registration, attendance &amp; category analytics</span>
                </li>
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-people-fill"></i></span>
                    <span>Role governance across admins, organizers &amp; students</span>
                </li>
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-shield-check"></i></span>
                    <span>Immutable security audit trail &amp; certificate moderation</span>
                </li>
            </ul>
        </div>

        <div class="auth-glass-card">
            <div>
                <div class="small text-uppercase fw-bold opacity-75">Restricted Access</div>
                <div class="fw-semibold">Protected by rate-limiting &amp; session guards</div>
            </div>
            <i class="bi bi-lock-fill fs-4 text-info"></i>
        </div>
    </section>

    <section class="auth-form-pane">
        <div class="auth-pane-topbar">
            <a href="{{ route('events.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Public Events
            </a>
            <button type="button" class="btn theme-toggle-btn" data-theme-toggle aria-label="Toggle dark and light mode" title="Toggle theme">
                <i class="bi bi-moon-stars-fill theme-icon-light"></i>
                <i class="bi bi-sun-fill theme-icon-dark"></i>
            </button>
        </div>

        <div class="auth-form-box">
            <div class="auth-form-icon"><i class="bi bi-shield-lock-fill"></i></div>
            <h1>Administrator Login</h1>
            <p class="text-muted mb-3">Sign in to manage users, events, feedback moderation, and analytics.</p>

            <div class="auth-notice mb-4 d-flex gap-2 align-items-start">
                <i class="bi bi-info-circle-fill text-primary mt-1"></i>
                <span>Authorized administrators only. Repeated failed sign-in attempts are temporarily blocked.</span>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (session('success'))
                <div class="alert alert-success" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Administrator email</label>
                    <div class="auth-input-group">
                        <i class="bi bi-envelope input-icon"></i>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required
                               autocomplete="username" autofocus placeholder="admin@college.edu"
                               class="form-control @error('email') is-invalid @enderror">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="auth-input-group has-toggle">
                        <i class="bi bi-key input-icon"></i>
                        <input type="password" id="password" name="password" required
                               autocomplete="current-password" placeholder="Enter your password"
                               class="form-control @error('password') is-invalid @enderror">
                        <button type="button" class="btn-toggle-password" data-target="password" aria-label="Show password" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                        <label class="form-check-label small fw-medium" for="remember">Remember me</label>
                    </div>
                    <span class="small text-muted"><i class="bi bi-shield-check me-1"></i>Encrypted session</span>
                </div>

                <button type="submit" class="btn btn-primary auth-submit-btn w-100">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Log in as Administrator
                </button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                <i class="bi bi-building-lock me-1"></i>{{ config('app.name') }} &middot; Executive Console
            </p>
        </div>
    </section>
</div>
@endsection
