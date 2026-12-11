@php($adminUser = auth()->user())
@php($adminInitials = collect(explode(' ', trim($adminUser->name)))->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode(''))

<!-- Sidebar -->
<aside class="admin-sidebar" id="adminSidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <i class="fas fa-globe"></i>
        </div>
        <div>
            <div class="sidebar-brand-text">TravelNest</div>
            <div class="sidebar-brand-subtitle">{{ $adminUser->isSuperAdmin() ? 'SUPER ADMIN' : 'ADMIN PANEL' }}</div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <!-- MAIN -->
        <div class="nav-group-label">MAIN</div>
        @if ($adminUser->hasAdminPermission('admin.dashboard.view'))
            <a href="{{ url('/admin/dashboard') }}" class="sidebar-nav-item dashboard-nav-item {{ request()->is('admin/dashboard') ? 'active' : '' }}">
                <i class="fas fa-chart-line"></i>
                <span class="nav-label-text">Dashboard</span>
            </a>
        @endif
        @if ($adminUser->hasAdminPermission('admin.agencies.manage'))
            <a href="{{ url('/admin/agencies') }}" class="sidebar-nav-item {{ request()->is('admin/agencies*') ? 'active' : '' }}">
                <i class="fas fa-building"></i>
                <span class="nav-label-text">Agencies</span>
            </a>
        @endif
        @if ($adminUser->hasAdminPermission('admin.users.manage'))
            <a href="{{ url('/admin/users') }}" class="sidebar-nav-item {{ request()->is('admin/users*') ? 'active' : '' }}">
                <i class="fas fa-users"></i>
                <span class="nav-label-text">Users</span>
            </a>
        @endif
        @if ($adminUser->hasAdminPermission('admin.inventory.manage'))
            <a href="{{ url('/admin/packages') }}" class="sidebar-nav-item {{ request()->is('admin/packages*') ? 'active' : '' }}">
                <i class="fas fa-box-open"></i>
                <span class="nav-label-text">Tour Packages</span>
            </a>
        @endif
        @if ($adminUser->hasAdminPermission('admin.bookings.manage'))
            <a href="{{ url('/admin/bookings') }}" class="sidebar-nav-item {{ request()->is('admin/bookings*') ? 'active' : '' }}">
                <i class="fas fa-calendar-check"></i>
                <span class="nav-label-text">Bookings</span>
            </a>
        @endif

        <!-- MANAGEMENT -->
        @if ($adminUser->hasAdminPermission('admin.inventory.manage') || $adminUser->hasAdminPermission('admin.payments.manage') || $adminUser->hasAdminPermission('admin.reports.view'))
            <div class="nav-group-label">MANAGEMENT</div>
            @if ($adminUser->hasAdminPermission('admin.inventory.manage'))
                <a href="{{ route('admin.reviews') }}" class="sidebar-nav-item {{ request()->is('admin/reviews*') ? 'active' : '' }}">
                    <i class="fas fa-star"></i>
                    <span class="nav-label-text">Package Reviews</span>
                </a>
                <a href="{{ url('/admin/hotels') }}" class="sidebar-nav-item {{ request()->is('admin/hotels*') ? 'active' : '' }}">
                    <i class="fas fa-hotel"></i>
                    <span class="nav-label-text">Hotels</span>
                </a>
                <a href="{{ url('/admin/transport') }}" class="sidebar-nav-item {{ request()->is('admin/transport*') ? 'active' : '' }}">
                    <i class="fas fa-bus"></i>
                    <span class="nav-label-text">Transport</span>
                </a>
                <a href="{{ url('/admin/coupons') }}" class="sidebar-nav-item {{ request()->is('admin/coupons*') ? 'active' : '' }}">
                    <i class="fas fa-tags"></i>
                    <span class="nav-label-text">Coupons</span>
                </a>
            @endif
            @if ($adminUser->hasAdminPermission('admin.payments.manage'))
                <a href="{{ url('/admin/payments') }}" class="sidebar-nav-item {{ request()->is('admin/payments*') ? 'active' : '' }}">
                    <i class="fas fa-credit-card"></i>
                    <span class="nav-label-text">Payments</span>
                </a>
            @endif
            @if ($adminUser->hasAdminPermission('admin.reports.view'))
                <a href="{{ url('/admin/reports') }}" class="sidebar-nav-item {{ request()->is('admin/reports*') ? 'active' : '' }}">
                    <i class="fas fa-chart-bar"></i>
                    <span class="nav-label-text">Reports</span>
                </a>
            @endif
        @endif

        <!-- CMS -->
        @if ($adminUser->hasAdminPermission('admin.cms.manage'))
            <div class="nav-group-label">CMS</div>
            <a href="{{ url('/admin/home-content') }}" class="sidebar-nav-item {{ request()->is('admin/home-content*') ? 'active' : '' }}">
                <i class="fas fa-house"></i>
                <span class="nav-label-text">Home Content</span>
            </a>
            <a href="{{ url('/admin/page-heroes') }}" class="sidebar-nav-item {{ request()->is('admin/page-heroes*') ? 'active' : '' }}">
                <i class="fas fa-image"></i>
                <span class="nav-label-text">Page Heroes</span>
            </a>
            <a href="{{ url('/admin/experiences') }}" class="sidebar-nav-item {{ request()->is('admin/experiences*') ? 'active' : '' }}">
                <i class="fas fa-compass"></i>
                <span class="nav-label-text">Experiences</span>
            </a>
            <a href="{{ url('/admin/stories') }}" class="sidebar-nav-item {{ request()->is('admin/stories*') ? 'active' : '' }}">
                <i class="fas fa-book-open"></i>
                <span class="nav-label-text">Stories</span>
            </a>
        @endif

        <!-- SYSTEM -->
        @if ($adminUser->hasAdminPermission('admin.settings.manage') || $adminUser->hasAdminPermission('admin.audit.view'))
            <div class="nav-group-label">SYSTEM</div>
            @if ($adminUser->hasAdminPermission('admin.settings.manage'))
                <a href="{{ url('/admin/settings') }}" class="sidebar-nav-item {{ request()->is('admin/settings*') ? 'active' : '' }}">
                    <i class="fas fa-cog"></i>
                    <span class="nav-label-text">Settings</span>
                </a>
            @endif
            @if ($adminUser->hasAdminPermission('admin.audit.view'))
                <a href="{{ route('admin.activity') }}" class="sidebar-nav-item {{ request()->is('admin/activity*') ? 'active' : '' }}">
                    <i class="fas fa-clipboard-list"></i>
                    <span class="nav-label-text">Activity Log</span>
                </a>
            @endif
        @endif
    </nav>

    <!-- User Section -->
    <div class="sidebar-user-section">
        <div class="sidebar-user-avatar">{{ $adminInitials }}</div>
        <div class="sidebar-user-info">
            <div class="sidebar-user-name">{{ $adminUser->name }}</div>
            <div class="sidebar-user-email">{{ $adminUser->email }}</div>
        </div>
        <form method="POST" action="{{ $adminUser->isSuperAdmin() ? route('super-admin.logout') : route('logout') }}">
            @csrf
            <button class="sidebar-logout-btn" title="Logout" aria-label="Logout" type="submit">
                <i class="fas fa-sign-out-alt"></i>
            </button>
        </form>
    </div>
</aside>

<!-- Mobile Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
