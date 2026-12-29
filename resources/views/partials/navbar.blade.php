@php $user = auth()->user(); @endphp
<nav class="navbar navbar-expand-lg app-nav">
    <div class="container">
        <a class="navbar-brand" href="{{ $user ? route($user->role->value . '.dashboard') : route('events.index') }}">
            <span class="brand-mark"><i class="bi bi-stars"></i></span>
            <span class="brand-name">Cultural Events</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto ms-lg-3 gap-lg-1">
                @auth
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('*.dashboard') ? 'active' : '' }}" href="{{ route($user->role->value . '.dashboard') }}">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
                    </li>
                @endauth
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('events.index', 'events.show', 'events.edit') ? 'active' : '' }}" href="{{ route('events.index') }}">
                        <i class="bi bi-calendar-event me-1"></i>{{ $user?->isStaff() ? 'All Events' : 'Events' }}</a>
                </li>

                @if ($user?->isStudent())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('registrations.*') ? 'active' : '' }}" href="{{ route('registrations.index') }}">
                            <i class="bi bi-ticket-perforated me-1"></i>My Registrations</a>
                    </li>
                @endif

                @if ($user?->isStaff())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('events.create') ? 'active' : '' }}" href="{{ route('events.create') }}">
                            <i class="bi bi-plus-circle me-1"></i>Add Event</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('attendance.*') ? 'active' : '' }}" href="{{ route('attendance.index') }}">
                            <i class="bi bi-qr-code-scan me-1"></i>Scan QR</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('analytics.*') ? 'active' : '' }}" href="{{ route('analytics.index') }}">
                            <i class="bi bi-bar-chart-line me-1"></i>Analytics</a>
                    </li>
                @endif

                @if ($user?->isAdmin())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('approvals.*') ? 'active' : '' }}" href="{{ route('approvals.index') }}">
                            <i class="bi bi-patch-check me-1"></i>Approvals
                            @php $pendingTotal = \App\Models\CulturalEvent::where('approval_status', 'pending')->count(); @endphp
                            @if ($pendingTotal) <span class="badge rounded-pill nav-badge">{{ $pendingTotal }}</span> @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                            <i class="bi bi-people me-1"></i>Users</a>
                    </li>
                @endif
            </ul>

            <ul class="navbar-nav align-items-lg-center gap-lg-2">
                @auth
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <span class="d-lg-none d-xl-inline">{{ $user->name }}</span>
                            <span class="role-pill {{ $user->role->badgeClass() }}">{{ $user->role->label() }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text small text-muted">{{ $user->email }}</span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @else
                    <li class="nav-item"><a class="btn btn-accent btn-sm" href="{{ route('register') }}">Sign up</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>
