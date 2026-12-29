@extends('layouts.app')

@section('title', 'Organizer Login')

@section('content')
<div class="panel login-organizer">
    <div class="row g-0">
        <div class="col-md-6 intro">
            <h1 class="h2">Organizer Login</h1>
            <p>Manage events, attendees and check-ins.</p>
            <ul class="list-unstyled mt-4 mb-0">
                <li><i class="bi bi-calendar2-event" aria-hidden="true"></i>Create events and send them for approval</li>
                <li><i class="bi bi-people" aria-hidden="true"></i>Track registrations and the waitlist</li>
                <li><i class="bi bi-qr-code-scan" aria-hidden="true"></i>Check guests in by scanning QR tickets</li>
            </ul>
        </div>
        <div class="col-md-6 p-4">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    @foreach ($errors->all() as $error)
                        <div><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('organizer.login.store') }}" novalidate>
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
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Log in as Organizer
                </button>
            </form>

            <p class="text-center text-muted small mt-3 mb-0">Organizer accounts are managed by an administrator.</p>
        </div>
    </div>
</div>
@endsection
