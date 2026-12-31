@extends('layouts.app')

@section('title', 'Organizer Login')
@section('auth_page', '1')

@section('content')
<div class="auth-split auth-theme-organizer">
    <section class="auth-visual" style="background-image: url('{{ asset('images/auth/organizer-bg.jpg') }}')">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <a href="{{ route('events.index') }}" class="auth-visual-brand">
                <span class="brand-mark"><i class="bi bi-stars"></i></span>
                <span>Cultural Events</span>
            </a>
            <span class="auth-role-chip"><i class="bi bi-megaphone-fill"></i>Organizer Studio</span>
        </div>

        <div class="auth-visual-copy my-4">
            <span class="small fw-bold text-uppercase opacity-75" style="letter-spacing:.1em">Backstage Event Operations</span>
            <h2>Bring unforgettable cultural stages to life.</h2>
            <p>Plan productions, manage registrations and waitlists, check in students with QR scanning, and issue verified certificates.</p>
            <ul class="auth-feature-list">
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-calendar2-plus-fill"></i></span>
                    <span>Create events with rich posters &amp; approval workflows</span>
                </li>
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-qr-code-scan"></i></span>
                    <span>Fast camera-based QR ticket check-in at the gate</span>
                </li>
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-award-fill"></i></span>
                    <span>One-click &amp; bulk digital certificate issuance</span>
                </li>
            </ul>
        </div>

        <div class="auth-glass-card">
            <div>
                <div class="small text-uppercase fw-bold opacity-75">Organizer Hub</div>
                <div class="fw-semibold">Manage events, attendees &amp; student reviews</div>
            </div>
            <i class="bi bi-lightning-charge-fill fs-4 text-info"></i>
        </div>
    </section>

    <section class="auth-form-pane">
        <div class="auth-pane-topbar">
            <a href="{{ route('events.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Browse Events
            </a>
            <button type="button" class="btn theme-toggle-btn" data-theme-toggle aria-label="Toggle dark and light mode" title="Toggle theme">
                <i class="bi bi-moon-stars-fill theme-icon-light"></i>
                <i class="bi bi-sun-fill theme-icon-dark"></i>
            </button>
        </div>

        <div class="auth-form-box">
            <div class="auth-form-icon"><i class="bi bi-easel2-fill"></i></div>
            <h1>Organizer Login</h1>
            <p class="text-muted mb-4">Sign in to create events, track attendance, and manage approvals.</p>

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

            <form method="POST" action="{{ route('organizer.login.store') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Organizer email</label>
                    <div class="auth-input-group">
                        <i class="bi bi-envelope input-icon"></i>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required
                               autocomplete="username" autofocus placeholder="organizer@college.edu"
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
                    <span class="small text-muted">Faculty &amp; Club Leads</span>
                </div>

                <button type="submit" class="btn btn-primary auth-submit-btn w-100">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Log in as Organizer
                </button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                <i class="bi bi-info-circle me-1"></i>Organizer accounts are provisioned by your university administrator.
            </p>
        </div>
    </section>
</div>
@endsection
