@extends('layouts.app')

@section('title', 'Student Login')

@section('content')
<div class="ticket login-student">
    <div class="ticket-top text-center">
        <i class="bi bi-mortarboard fs-1" aria-hidden="true"></i>
        <h1 class="h3 ticket-title mb-1">Student Login</h1>
        <p class="mb-0">Access events, registrations and tickets.</p>
    </div>
    <div class="ticket-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $error)
                    <div><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('student.login.store') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Email address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username" autofocus
                       class="form-control @error('email') is-invalid @enderror">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password"
                       class="form-control @error('password') is-invalid @enderror">
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                <label class="form-check-label" for="remember">Remember Me</label>
            </div>
            <button type="submit" class="btn btn-accent w-100">
                <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Log in as Student
            </button>
        </form>

        <p class="text-center text-muted mt-3 mb-0">New student? <a href="{{ route('register') }}">Create an account</a></p>
    </div>
</div>
@endsection
