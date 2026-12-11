@extends('layouts.agency')

@section('title', 'Agency Dashboard')
@section('page-title', 'Agency Dashboard')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($agency->status !== 'approved')
        <div class="alert alert-warning">
            Your agency account is <strong>{{ ucfirst($agency->status) }}</strong>. For questions about verification,
            <a href="{{ route('contact') }}" class="alert-link">contact TravelNest support</a>.
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="mb-1">Welcome, {{ $agency->name }}</h2>
            <p class="text-muted-tn mb-0">Your agency performance and booking activity at a glance.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn-outline-tn" href="{{ route('agency.availability') }}">
                <i class="fas fa-calendar-days me-1"></i> Availability
            </a>
            <a class="btn-outline-tn" href="{{ route('agency.earnings') }}">
                <i class="fas fa-chart-line me-1"></i> Earnings report
            </a>
            <a class="btn-outline-tn" href="{{ route('agency.packages.index') }}">
                <i class="fas fa-box-open me-1"></i> Manage packages
            </a>
            <a class="btn-primary-tn btn-orange-tn" href="{{ route('agency.packages.create') }}">
                <i class="fas fa-plus me-1"></i> Create package
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted-tn mb-1">Packages</p>
                        <div class="stat-value">{{ number_format($totalPackages) }}</div>
                        <small class="text-muted-tn">{{ number_format($activePackages) }} active</small>
                    </div>
                    <div class="stat-icon stat-icon-primary"><i class="fas fa-box-open"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted-tn mb-1">Total bookings</p>
                        <div class="stat-value">{{ number_format($totalBookings) }}</div>
                        <small class="text-muted-tn">{{ number_format($pendingBookings) }} pending</small>
                    </div>
                    <div class="stat-icon stat-icon-warning"><i class="fas fa-calendar-check"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted-tn mb-1">Upcoming trips</p>
                        <div class="stat-value">{{ number_format($upcomingTrips) }}</div>
                        <small class="text-muted-tn">{{ number_format($confirmedBookings) }} confirmed</small>
                    </div>
                    <div class="stat-icon stat-icon-success"><i class="fas fa-plane-departure"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted-tn mb-1">Gross collected</p>
                        <div class="stat-value">{{ number_format($paidRevenue, 2) }}</div>
                        <small class="text-muted-tn">BDT · {{ number_format($completedBookings) }} trips completed</small>
                    </div>
                    <div class="stat-icon stat-icon-primary"><i class="fas fa-coins"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card-tn">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
            <div>
                <h3 class="mb-1">Recent bookings</h3>
                <p class="text-muted-tn mb-0">Bookings associated with your agency.</p>
            </div>
            <span class="tn-badge tn-badge-secondary">{{ number_format($totalBookings) }} total</span>
        </div>
        <div class="tn-table-wrap">
            <table class="tn-table">
                <thead>
                    <tr>
                        <th>Booking</th>
                        <th>Customer</th>
                        <th>Package</th>
                        <th>Travel date</th>
                        <th>Booking status</th>
                        <th>Payment</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentBookings as $booking)
                        @php
                            $latestPayment = $booking->payments->sortByDesc('created_at')->first();
                            $bookingBadge = match ($booking->status) {
                                'confirmed', 'completed' => 'success',
                                'pending' => 'warning',
                                'cancelled' => 'danger',
                                default => 'muted',
                            };
                            $paymentStatus = $latestPayment?->status ?? 'unpaid';
                            $paymentBadge = match ($paymentStatus) {
                                'success', 'paid' => 'success',
                                'pending' => 'warning',
                                'failed' => 'danger',
                                default => 'muted',
                            };
                        @endphp
                        <tr>
                            <td><span class="booking-id">{{ $booking->booking_reference }}</span></td>
                            <td>{{ $booking->user?->name ?? 'Customer' }}</td>
                            <td>{{ $booking->package_name }}</td>
                            <td>{{ $booking->travel_date?->format('M d, Y') ?? 'Flexible' }}</td>
                            <td><span class="tn-badge tn-badge-{{ $bookingBadge }}">{{ ucfirst($booking->status) }}</span></td>
                            <td><span class="tn-badge tn-badge-{{ $paymentBadge }}">
                                {{ in_array($paymentStatus, ['success', 'paid'], true) ? 'Paid' : ucfirst($paymentStatus) }}
                            </span></td>
                            <td class="text-end">{{ number_format($booking->amount, 2) }} {{ $booking->currency ?? 'BDT' }}</td>
                            <td class="text-end">
                                @if (in_array($booking->status, ['pending', 'confirmed'], true))
                                    <form method="POST" action="{{ route('agency.bookings.status', $booking) }}"
                                        class="d-inline-flex gap-2 justify-content-end">
                                        @csrf
                                        @method('PUT')
                                        <select name="status" class="tn-form-control" style="width:125px;">
                                            @if ($booking->status === 'pending')
                                                <option value="confirmed">Confirm</option>
                                                <option value="cancelled">Cancel</option>
                                            @else
                                                <option value="completed">Complete</option>
                                                <option value="cancelled">Cancel</option>
                                            @endif
                                        </select>
                                        <button type="submit" class="btn-outline-tn btn-sm-tn">Update</button>
                                    </form>
                                @else
                                    <span class="text-muted-tn">Closed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted-tn py-4">
                                No bookings yet. Your new bookings will appear here.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
