@php
    $user = auth()->user();
    $home = $user ? route($user->role->value . '.dashboard') : route('events.index');
    $pendingMine = $user?->isAdmin()
        ? \App\Models\CulturalEvent::where('approval_status', 'pending')->count()
        : ($user?->isOrganizer() ? $user->organizedEvents()->where('approval_status', 'pending')->count() : 0);

    // Grouped navigation sections strictly using existing routes and permissions.
    // Item format: [label, icon, url, active route patterns, badge]
    $navGroups = [];

    if ($user?->isAdmin()) {
        $navGroups = [
            ['Overview', [
                ['Dashboard', 'grid-1x2-fill', $home, ['*.dashboard'], 0],
                ['Analytics', 'bar-chart-line-fill', route('analytics.index'), ['analytics.*'], 0],
                ['Calendar', 'calendar3', route('calendar.index'), ['calendar.*'], 0],
            ]],
            ['Management', [
                ['Events', 'calendar-event-fill', route('events.index'), ['events.index', 'events.show', 'events.edit', 'events.create', 'events.attendees*'], 0],
                ['Approvals', 'patch-check-fill', route('approvals.index'), ['approvals.*'], $pendingMine],
                ['Users', 'people-fill', route('users.index'), ['users.*'], 0],
                ['Attendance', 'qr-code-scan', route('attendance.index'), ['attendance.*'], 0],
                ['Certificates', 'award-fill', route('certificates.index'), ['certificates.index', 'certificates.show', 'portal.certificates.verify'], 0],
            ]],
            ['Moderation & Audit', [
                ['Feedback', 'chat-square-quote-fill', route('admin.feedback.index'), ['admin.feedback.*'], 0],
                ['Activity Logs', 'shield-check', route('activity-logs.index'), ['activity-logs.*'], 0],
            ]],
        ];
    } elseif ($user?->isOrganizer()) {
        $navGroups = [
            ['Overview', [
                ['Dashboard', 'grid-1x2-fill', $home, ['*.dashboard'], 0],
                ['Analytics', 'bar-chart-line-fill', route('analytics.index'), ['analytics.*'], 0],
                ['Calendar', 'calendar3', route('calendar.index'), ['calendar.*'], 0],
            ]],
            ['Event Workspace', [
                ['My Events', 'calendar-event-fill', route('events.index'), ['events.index', 'events.show', 'events.edit', 'events.attendees*'], 0],
                ['Create Event', 'plus-circle-fill', route('events.create'), ['events.create'], 0],
                ['Approvals', 'patch-check-fill', route('approvals.index'), ['approvals.*'], $pendingMine],
            ]],
            ['Engagement', [
                ['Attendance Scanner', 'qr-code-scan', route('attendance.index'), ['attendance.*'], 0],
                ['Certificates', 'award-fill', route('certificates.index'), ['certificates.index', 'events.certificates*', 'certificates.show', 'portal.certificates.verify'], 0],
                ['Feedback', 'star-half', route('organizer.feedback.index'), ['organizer.feedback.*'], 0],
            ]],
        ];
    } elseif ($user?->isStudent()) {
        $navGroups = [
            ['Explore', [
                ['Dashboard', 'grid-1x2-fill', $home, ['*.dashboard'], 0],
                ['Browse Events', 'compass-fill', route('events.index'), ['events.index', 'events.show'], 0],
                ['Calendar', 'calendar3', route('calendar.index'), ['calendar.*'], 0],
            ]],
            ['My Activity', [
                ['My Registrations', 'ticket-perforated-fill', route('registrations.index'), ['registrations.*'], 0],
                ['My Certificates', 'award-fill', route('student.certificates.index'), ['student.certificates.*', 'certificates.show', 'portal.certificates.verify'], 0],
                ['Feedback', 'star-half', route('student.feedback.index'), ['student.feedback.*', 'feedback.*'], 0],
            ]],
        ];
    }
@endphp

@auth
    <header class="app-topbar app-nav">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar"
                    aria-controls="sidebar" aria-label="Open navigation">
                <i class="bi bi-list"></i>
            </button>
            <button class="btn btn-icon d-none d-lg-inline-flex" type="button" id="sidebarCollapseBtn"
                    aria-label="Toggle sidebar" title="Collapse or expand sidebar">
                <i class="bi bi-layout-sidebar-inset"></i>
            </button>
            <a class="brand d-lg-none" href="{{ $home }}">
                <span class="brand-mark"><i class="bi bi-stars"></i></span>
                <span class="brand-name d-none d-sm-inline">Cultural Events</span>
            </a>
            <div class="topbar-crumb d-none d-md-flex align-items-center gap-2">
                <span class="topbar-portal-badge {{ $user->role->badgeClass() }}">
                    <i class="bi bi-shield-fill-check me-1"></i>{{ $user->role->label() }} Portal
                </span>
                <span class="text-muted small">·</span>
                <span class="text-muted small fw-medium">@yield('title', 'Dashboard')</span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 ms-auto">
            <button type="button" class="btn theme-toggle-btn" data-theme-toggle aria-label="Toggle dark and light mode" title="Toggle theme">
                <i class="bi bi-moon-stars-fill theme-icon-light"></i>
                <i class="bi bi-sun-fill theme-icon-dark"></i>
            </button>

            <a href="{{ route('calendar.index') }}" class="btn btn-icon d-none d-sm-inline-flex" title="Event Calendar" aria-label="Event Calendar">
                <i class="bi bi-calendar3"></i>
            </a>

            <div class="dropdown">
                <button class="btn user-chip dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar avatar-{{ $user->role->value }}">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="d-none d-sm-inline user-chip-meta">
                        <span class="user-chip-name">{{ $user->name }}</span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-bold small text-truncate" style="max-width:210px">{{ $user->name }}</div>
                        <div class="text-muted small text-truncate" style="max-width:210px">{{ $user->email }}</div>
                        <span class="role-pill {{ $user->role->badgeClass() }} mt-1">{{ $user->role->label() }}</span>
                    </li>
                    <li class="pt-1">
                        <a class="dropdown-item" href="{{ $home }}"><i class="bi bi-grid-1x2 me-2"></i>Dashboard</a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('portal.certificates.verify') }}"><i class="bi bi-patch-check me-2"></i>Verify certificate</a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <aside class="app-sidebar app-nav offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Main navigation">
        <div class="sidebar-brand">
            <a class="brand" href="{{ $home }}">
                <span class="brand-mark"><i class="bi bi-stars"></i></span>
                <span class="sidebar-text">
                    <span class="brand-name d-block lh-1">Cultural Events</span>
                    <span class="brand-sub">University Platform</span>
                </span>
            </a>
            <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close"></button>
        </div>

        <nav class="sidebar-links">
            @foreach ($navGroups as [$groupTitle, $items])
                <div class="sidebar-group">
                    <div class="sidebar-group-label sidebar-text">{{ $groupTitle }}</div>
                    @foreach ($items as [$label, $icon, $url, $patterns, $badge])
                        @php $isActive = request()->routeIs(...$patterns); @endphp
                        <a class="side-link {{ $isActive ? 'active' : '' }}" href="{{ $url }}"
                           title="{{ $label }}"
                           @if ($isActive) aria-current="page" @endif>
                            <i class="bi bi-{{ $icon }}"></i>
                            <span class="sidebar-text">{{ $label }}</span>
                            @if ($badge)
                                <span class="badge rounded-pill nav-badge sidebar-text">{{ $badge }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-profile">
                <span class="avatar avatar-{{ $user->role->value }}">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="sidebar-profile-meta sidebar-text">
                    <div class="fw-bold small text-truncate">{{ $user->name }}</div>
                    <div class="small text-muted text-truncate">{{ $user->role->label() }} Account</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="sidebar-text ms-auto">
                    @csrf
                    <button type="submit" class="btn btn-icon btn-sm" title="Log out" aria-label="Log out">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>
@else
    <header class="guest-bar app-nav">
        <a class="brand" href="{{ $home }}">
            <span class="brand-mark"><i class="bi bi-stars"></i></span>
            <span>
                <span class="brand-name d-block lh-1">Cultural Events</span>
                <span class="brand-sub d-none d-sm-block">University Platform</span>
            </span>
        </a>
        <div class="d-flex align-items-center gap-2 ms-auto">
            <a class="btn btn-sm btn-outline-secondary d-none d-sm-inline-flex" href="{{ route('events.index') }}">
                <i class="bi bi-compass me-1"></i>Events
            </a>
            <a class="btn btn-sm btn-outline-secondary d-none d-md-inline-flex" href="{{ route('certificates.verify') }}">
                <i class="bi bi-patch-check me-1"></i>Verify Certificate
            </a>
            <button type="button" class="btn theme-toggle-btn" data-theme-toggle aria-label="Toggle dark and light mode" title="Toggle theme">
                <i class="bi bi-moon-stars-fill theme-icon-light"></i>
                <i class="bi bi-sun-fill theme-icon-dark"></i>
            </button>
            <a class="btn btn-sm btn-primary" href="{{ route('register') }}"><i class="bi bi-person-plus me-1"></i>Sign up</a>
        </div>
    </header>
@endauth
