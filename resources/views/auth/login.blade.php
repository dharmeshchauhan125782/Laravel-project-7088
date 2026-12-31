@extends('layouts.app')

@section('title', 'Log in')

@section('content')
<div class="auth-wrap">
    <div class="panel panel-body auth-card">
        <div class="text-center mb-4">
            <span class="brand-mark mx-auto mb-2" style="width:52px;height:52px;font-size:1.5rem"><i class="bi bi-stars"></i></span>
            <h1 class="h3 mb-1">Welcome back</h1>
            <p class="text-muted mb-0">Log in to manage or register for cultural events.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="form-control @error('email') is-invalid @enderror">
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password"
                       class="form-control @error('password') is-invalid @enderror">
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                <label class="form-check-label" for="remember">Keep me signed in</label>
            </div>
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right me-1"></i>Log in</button>
        </form>

        <p class="text-center text-muted mt-3 mb-0">New student? <a href="{{ route('register') }}">Create an account</a></p>
    </div>

    @if (app()->environment('local'))
        <div class="demo-creds mt-3">
            <strong><i class="bi bi-info-circle me-1"></i>Demo accounts</strong> <span class="text-muted">(local only, password: <code>password</code>)</span>
            <div class="mt-1">
                <code>organizer@example.com</code> &middot; <code>student@example.com</code>
            </div>
        </div>
    @endif
</div>
@endsection
