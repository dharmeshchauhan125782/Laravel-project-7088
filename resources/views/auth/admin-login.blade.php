@extends('layouts.app')

@section('title', 'Administrator Login')

@section('content')
<div class="login-admin p-4">
    <h1 class="h3 mb-1"><i class="bi bi-shield-lock me-2" aria-hidden="true"></i>Administrator Login</h1>
    <p class="text-muted">Manage users, approvals and analytics.</p>
    <p class="notice">Authorized administrators only. Repeated failed attempts are temporarily blocked.</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach ($errors->all() as $error)
                <div><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.login.store') }}" novalidate>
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
            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Log in as Administrator
        </button>
    </form>

</div>
@endsection
