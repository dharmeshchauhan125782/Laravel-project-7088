@extends('layouts.app')

@section('title', 'Create account')

@section('content')
<div class="auth-wrap">
    <div class="panel panel-body auth-card">
        <div class="text-center mb-4">
            <h1 class="h3 mb-1">Create your student account</h1>
            <p class="text-muted mb-0">Register for events and get a QR ticket for entry.</p>
        </div>

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Full name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus maxlength="100" autocomplete="name"
                       class="form-control @error('name') is-invalid @enderror">
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="username"
                       class="form-control @error('email') is-invalid @enderror">
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" required autocomplete="new-password"
                       class="form-control @error('password') is-invalid @enderror">
                <div class="form-text">At least 8 characters, with letters and numbers.</div>
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label for="password_confirmation" class="form-label">Confirm password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="form-control">
            </div>
            <button type="submit" class="btn btn-accent w-100"><i class="bi bi-person-plus me-1"></i>Create account</button>
        </form>

        <p class="text-center text-muted mt-3 mb-0">Already registered? <a href="{{ route('student.login') }}">Log in</a></p>
    </div>
</div>
@endsection
