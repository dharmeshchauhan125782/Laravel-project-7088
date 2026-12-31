@extends('layouts.app')

@section('title', 'Create Student Account')
@section('auth_page', '1')

@section('content')
<div class="auth-split auth-theme-register">
    <section class="auth-visual" style="background-image: url('{{ asset('images/auth/register-bg.jpg') }}')">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <a href="{{ route('events.index') }}" class="auth-visual-brand">
                <span class="brand-mark"><i class="bi bi-stars"></i></span>
                <span>Cultural Events</span>
            </a>
            <span class="auth-role-chip"><i class="bi bi-stars"></i>Join the Community</span>
        </div>

        <div class="auth-visual-copy my-4">
            <span class="small fw-bold text-uppercase opacity-75" style="letter-spacing:.1em">Student Onboarding</span>
            <h2>Create your pass to every campus event.</h2>
            <p>Sign up in seconds to explore music nights, dance competitions, art showcases, and earn official university certificates.</p>
            <ul class="auth-feature-list">
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-calendar-heart-fill"></i></span>
                    <span>Browse &amp; bookmark cultural events in one calendar</span>
                </li>
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-lightning-fill"></i></span>
                    <span>Get instant QR tickets for fast venue check-in</span>
                </li>
                <li>
                    <span class="auth-feature-icon"><i class="bi bi-star-fill"></i></span>
                    <span>Rate attended events and help shape future fests</span>
                </li>
            </ul>
        </div>

        <div class="auth-glass-card">
            <div>
                <div class="small text-uppercase fw-bold opacity-75">Free for Students</div>
                <div class="fw-semibold">Verified digital profile &amp; instant access</div>
            </div>
            <i class="bi bi-patch-check-fill fs-4 text-info"></i>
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
            <div class="auth-form-icon"><i class="bi bi-person-plus-fill"></i></div>
            <h1>Create your student account</h1>
            <p class="text-muted mb-4">Register for events and get a QR ticket for entry.</p>

            @if ($errors->any())
                <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                    <div>
                        Please fix the {{ $errors->count() }} highlighted {{ Str::plural('field', $errors->count()) }} below.
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="name" class="form-label">Full name</label>
                    <div class="auth-input-group">
                        <i class="bi bi-person input-icon"></i>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus maxlength="100"
                               autocomplete="name" placeholder="e.g. Aarav Patel"
                               class="form-control @error('name') is-invalid @enderror">
                    </div>
                    @error('name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <div class="auth-input-group">
                        <i class="bi bi-envelope input-icon"></i>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="150"
                               autocomplete="username" placeholder="you@college.edu"
                               class="form-control @error('email') is-invalid @enderror">
                    </div>
                    @error('email') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="auth-input-group has-toggle">
                        <i class="bi bi-key input-icon"></i>
                        <input type="password" id="password" name="password" required autocomplete="new-password"
                               placeholder="Create a strong password"
                               class="form-control @error('password') is-invalid @enderror">
                        <button type="button" class="btn-toggle-password" data-target="password" aria-label="Show password" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="form-text">At least 8 characters, with letters and numbers.</div>
                    @error('password') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Confirm password</label>
                    <div class="auth-input-group has-toggle">
                        <i class="bi bi-shield-lock input-icon"></i>
                        <input type="password" id="password_confirmation" name="password_confirmation" required
                               autocomplete="new-password" placeholder="Re-enter your password" class="form-control">
                        <button type="button" class="btn-toggle-password" data-target="password_confirmation" aria-label="Show confirm password" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-accent auth-submit-btn w-100">
                    <i class="bi bi-person-plus me-2"></i>Create account
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <span class="text-muted small">Already registered?</span>
                <a href="{{ route('student.login') }}" class="fw-bold small text-decoration-none ms-1">Log in <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </section>
</div>
@endsection
