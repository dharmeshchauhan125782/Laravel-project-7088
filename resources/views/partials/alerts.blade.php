@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert" data-autohide>
        <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- The login pages show their own messages inside the form. --}}
@if ($errors->any() && ! request()->routeIs('*.login'))
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        Please fix the {{ $errors->count() }} highlighted {{ Str::plural('problem', $errors->count()) }} below and save again.
    </div>
@endif
