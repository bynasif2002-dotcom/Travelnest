@extends('layouts.agency')

@section('title', 'Agency Earnings')
@section('page-title', 'Earnings Report')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="mb-1">Earnings report</h2>
            <p class="text-muted-tn mb-0">Paid revenue and refunded amounts for {{ $agency->name }}.</p>
        </div>
        <a class="btn-outline-tn" href="{{ route('agency.dashboard') }}">
            <i class="fas fa-arrow-left me-1"></i>Dashboard
        </a>
    </div>

    <form method="GET" action="{{ route('agency.earnings') }}" class="d-flex flex-wrap gap-2 mb-4">
        <input type="date" name="start" class="tn-form-control" value="{{ $start }}" aria-label="Start date">
        <input type="date" name="end" class="tn-form-control" value="{{ $end }}" aria-label="End date">
        <button type="submit" class="btn-primary-tn btn-orange-tn">Apply filter</button>
        <a href="{{ route('agency.earnings') }}" class="btn-outline-tn">Reset</a>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card h-100">
                <p class="text-muted-tn mb-1">Gross paid earnings</p>
                <div class="stat-value">{{ number_format($grossEarnings, 2) }} BDT</div>
                <small class="text-muted-tn">{{ number_format($paidPaymentCount) }} paid payments</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card h-100">
                <p class="text-muted-tn mb-1">Refunded amount</p>
                <div class="stat-value">{{ number_format($refundAmount, 2) }} BDT</div>
                <small class="text-muted-tn">Only marked-refunded bookings</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card h-100">
                <p class="text-muted-tn mb-1">Net earnings</p>
                <div class="stat-value">{{ number_format($netEarnings, 2) }} BDT</div>
                <small class="text-muted-tn">Gross earnings minus refunds</small>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card-tn p-3">
                <h3 class="mb-3">Earnings by package</h3>
                @forelse ($packageTotals as $packageName => $amount)
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <strong>{{ $packageName }}</strong>
                        <span>{{ number_format($amount, 2) }} BDT</span>
                    </div>
                @empty
                    <p class="text-muted-tn mb-0">No paid earnings in this period.</p>
                @endforelse
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card-tn p-3">
                <h3 class="mb-3">Recent paid payments</h3>
                <div class="tn-table-wrap">
                    <table class="tn-table">
                        <thead>
                            <tr>
                                <th>Booking</th>
                                <th>Package</th>
                                <th>Paid date</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($payments as $payment)
                                <tr>
                                    <td>{{ $payment->booking?->booking_reference ?? '-' }}</td>
                                    <td>{{ $payment->booking?->package_name ?? '-' }}</td>
                                    <td>{{ $payment->paid_at?->format('M d, Y') ?? '-' }}</td>
                                    <td class="text-end">{{ number_format($payment->amount, 2) }} BDT</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted-tn py-4">
                                        No paid payments in this period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
