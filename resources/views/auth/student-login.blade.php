@extends('layouts.app')

@section('title', 'Student Login')
@section('auth_page', '1')

@section('content')
<div class="auth-split auth-theme-student">
    <section class="auth-visual" style="background-image: url('{{ asset('images/auth/student-bg.jpg') }}')">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <a href="{{ route('events.index') }}" class="auth-visual-brand">
                <span class="brand-mark"><i class="bi bi-stars"></i></span>
                <span>Cultural Events</span>
            </a>
            <span class="auth-role-chip"><i class="bi bi-mortarboard-fill"></i>Student Campus Pass</span>
        </div>

        <div class="auth-visual-copy my-4">
            <span class="small fw-bold text-uppercase opacity-75" style="letter-spacing:.1em">Welcome Back to Campus Life</span>
            <h2>Discover concerts, fests &amp; cultural moments.</h2>
            <p>Reserve seats instantly, access your digital QR entry tickets, earn participation certificates, and share your reviews.</p>
            <ul class="auth-feature-list">
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-ticket-perforated-fill"></i></span>
                    <span>Instant seat booking &amp; automatic waitlist upgrades</span>
                </li>
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-qr-code"></i></span>
                    <span>Downloadable QR tickets ready right on your phone</span>
                </li>
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-patch-check-fill"></i></span>
                    <span>Verified PDF certificates you can share anywhere</span>
                </li>
            </ul>
        </div>

        <div class="auth-glass-card">
            <div>
                <div class="small text-uppercase fw-bold opacity-75">Ready for the next fest?</div>
                <div class="fw-semibold">Your tickets &amp; certificates are waiting</div>
            </div>
            <i class="bi bi-music-note-beamed fs-4 text-info"></i>
        </div>
    </section>

    <section class="auth-form-pane">
        <div class="auth-pane-topbar">
            <a href="{{ route('events.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Explore Events
            </a>
            <button type="button" class="btn theme-toggle-btn" data-theme-toggle aria-label="Toggle dark and light mode" title="Toggle theme">
                <i class="bi bi-moon-stars-fill theme-icon-light"></i>
                <i class="bi bi-sun-fill theme-icon-dark"></i>
            </button>
        </div>

        <div class="auth-form-box">
            <div class="auth-form-icon"><i class="bi bi-mortarboard-fill"></i></div>
            <h1>Student Login</h1>
            <p class="text-muted mb-4">Access your registered events, QR tickets, and earned certificates.</p>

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

            <form method="POST" action="{{ route('student.login.store') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Student email</label>
                    <div class="auth-input-group">
                        <i class="bi bi-envelope input-icon"></i>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required
                               autocomplete="username" autofocus placeholder="you@college.edu"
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
                </div>

                <button type="submit" class="btn btn-accent auth-submit-btn w-100">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Log in as Student
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <span class="text-muted small">New student?</span>
                <a href="{{ route('register') }}" class="fw-bold small text-decoration-none ms-1">Create an account <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </section>
</div>
@endsection
