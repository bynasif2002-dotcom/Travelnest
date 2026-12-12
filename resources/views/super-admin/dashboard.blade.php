@extends('layouts.admin')

@section('title', 'Super Admin Dashboard')
@section('page-title', 'Super Admin Dashboard')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <span class="tn-badge tn-badge-primary mb-2">Platform overview</span>
            <h2 class="mb-1">Super Admin command center</h2>
            <p class="text-muted-tn mb-0">Live activity and controls across TravelNest.</p>
        </div>
        <div class="text-muted-tn">{{ now()->format('l, M j, Y') }}</div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted-tn mb-1">Customers</p>
                        <div class="stat-value">{{ number_format($customerCount) }}</div>
                    </div>
                    <div class="stat-icon stat-icon-primary"><i class="fas fa-users"></i></div>
                </div>
                <a class="small text-decoration-none" href="{{ route('admin.users') }}">Manage users <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted-tn mb-1">Agencies</p>
                        <div class="stat-value">{{ number_format($agencyCount) }}</div>
                        <small class="text-muted-tn">{{ number_format($pendingAgencyCount) }} awaiting review</small>
                    </div>
                    <div class="stat-icon stat-icon-warning"><i class="fas fa-building"></i></div>
                </div>
                <a class="small text-decoration-none" href="{{ route('admin.agencies') }}">Review agencies <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted-tn mb-1">Bookings</p>
                        <div class="stat-value">{{ number_format($bookingCount) }}</div>
                        <small class="text-muted-tn">{{ number_format($pendingBookingCount) }} pending</small>
                    </div>
                    <div class="stat-icon stat-icon-success"><i class="fas fa-calendar-check"></i></div>
                </div>
                <a class="small text-decoration-none" href="{{ route('admin.bookings') }}">Manage bookings <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted-tn mb-1">Revenue collected</p>
                        <div class="stat-value">{{ number_format($revenue, 2) }}</div>
                        <small class="text-muted-tn">{{ config('app.currency', 'BDT') }} · {{ number_format($paymentCount) }} successful payments</small>
                    </div>
                    <div class="stat-icon stat-icon-primary"><i class="fas fa-coins"></i></div>
                </div>
                <a class="small text-decoration-none" href="{{ route('admin.payments') }}">Review payments <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="tn-card p-3">
                <div class="text-muted-tn small mb-1">Active packages</div>
                <div class="h4 mb-0">{{ number_format($activePackageCount) }}</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="tn-card p-3">
                <div class="text-muted-tn small mb-1">Completed trips</div>
                <div class="h4 mb-0">{{ number_format($completedBookingCount) }}</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="tn-card p-3">
                <div class="text-muted-tn small mb-1">Transactions captured</div>
                <div class="h4 mb-0">{{ number_format($paymentCount) }}</div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card-tn h-100">
                <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                    <div>
                        <h3 class="mb-1">Recent bookings</h3>
                        <p class="text-muted-tn mb-0">Newest platform reservations</p>
                    </div>
                    <a class="btn-outline-tn" href="{{ route('admin.bookings') }}">View all</a>
                </div>
                <div class="tn-table-wrap">
                    <table class="tn-table">
                        <thead>
                            <tr>
                                <th>Booking</th>
                                <th>Customer</th>
                                <th>Travel date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentBookings as $booking)
                                @php
                                    $bookingBadge = match ($booking->status) {
                                        'confirmed', 'completed' => 'success',
                                        'pending' => 'warning',
                                        'cancelled' => 'danger',
                                        default => 'muted',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div class="booking-id">{{ $booking->booking_reference }}</div>
                                        <small class="text-muted-tn">{{ $booking->package_name }}</small>
                                    </td>
                                    <td>{{ $booking->user?->name ?? 'Customer' }}</td>
                                    <td>{{ $booking->travel_date?->format('M d, Y') ?? 'Flexible' }}</td>
                                    <td><span class="tn-badge tn-badge-{{ $bookingBadge }}">{{ ucfirst($booking->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted-tn py-4">No bookings recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card-tn h-100">
                <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                    <div>
                        <h3 class="mb-1">Agency applications</h3>
                        <p class="text-muted-tn mb-0">Accounts waiting for verification</p>
                    </div>
                    <a class="btn-outline-tn" href="{{ route('admin.agencies') }}">Review all</a>
                </div>
                <div class="p-3">
                    @forelse ($pendingAgencies as $agency)
                        <div class="d-flex justify-content-between align-items-center gap-3 py-3 border-bottom">
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate">{{ $agency->name }}</div>
                                <div class="small text-muted-tn">{{ $agency->email }} · {{ $agency->packages_count }} packages</div>
                            </div>
                            <span class="tn-badge tn-badge-warning">Pending</span>
                        </div>
                    @empty
                        <div class="text-center text-muted-tn py-5">
                            <i class="fas fa-circle-check fa-2x text-success mb-3"></i>
                            <p class="mb-0">No agency applications need review.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card-tn p-3 p-lg-4">
        <div class="mb-3">
            <h3 class="mb-1">Platform modules</h3>
            <p class="text-muted-tn mb-0">Quick access to operational, financial, and content controls.</p>
        </div>
        <div class="row g-3">
            @foreach ([
                ['Agencies', 'Verify partner accounts', 'admin.agencies', 'fa-building'],
                ['Users & staff', 'Manage accounts and staff roles', 'admin.users', 'fa-users'],
                ['Bookings', 'Review and update reservations', 'admin.bookings', 'fa-calendar-check'],
                ['Packages', 'Maintain travel inventory', 'admin.packages', 'fa-suitcase-rolling'],
                ['Hotels', 'Manage hotel listings', 'admin.hotels.index', 'fa-hotel'],
                ['Transport', 'Manage transport options', 'admin.transport.index', 'fa-bus'],
                ['Coupons', 'Manage promotional codes', 'admin.coupons.index', 'fa-tags'],
                ['Payments', 'Review transactions', 'admin.payments', 'fa-credit-card'],
                ['Reports', 'Explore platform performance', 'admin.reports', 'fa-chart-column'],
                ['Notifications', 'Review platform alerts', 'admin.notifications', 'fa-bell'],
                ['Activity log', 'Review administrative changes', 'admin.activity', 'fa-clipboard-list'],
                ['Settings', 'Configure platform preferences', 'admin.settings', 'fa-sliders'],
                ['Home content', 'Manage homepage sections', 'admin.home-content.edit', 'fa-house'],
                ['Page heroes', 'Update destination banners', 'admin.page-heroes.index', 'fa-image'],
                ['Experiences', 'Curate travel experiences', 'admin.experiences.index', 'fa-compass'],
                ['Stories', 'Manage travel stories', 'admin.stories.index', 'fa-book-open'],
            ] as [$label, $description, $route, $icon])
                <div class="col-sm-6 col-lg-3">
                    <a href="{{ route($route) }}" class="tn-card d-block h-100 p-3 text-decoration-none">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="stat-icon stat-icon-primary"><i class="fas {{ $icon }}"></i></span>
                            <span class="fw-semibold text-dark">{{ $label }}</span>
                        </div>
                        <span class="small text-muted-tn">{{ $description }}</span>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endsection
