@extends('layouts.app')

@section('title', 'My Bookings')

@section('content')
    <section class="my-bookings-page">
        <div class="container my-5">
            {{-- Page Header --}}
            <div class="mb-5">
                <h1 class="mb-2">
                    <i class="fas fa-book me-2 text-primary"></i>My Bookings
                </h1>
                <p class="text-muted">View and manage all your travel bookings and payments</p>
            </div>

            {{-- No Bookings State --}}
            @if ($bookings->isEmpty())
                <div class="alert alert-info text-center py-5">
                    <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                    <h5>No bookings yet</h5>
                    <p class="mb-0">Start exploring our packages and make your first booking today!</p>
                </div>
            @else
                {{-- Bookings List --}}
                <div class="row">
                    @foreach ($bookings as $booking)
                        <div class="col-lg-6 col-xxl-4 mb-4">
                            <div class="card shadow-sm h-100 booking-card">
                                {{-- Card Header with Status Badges --}}
                                <div class="card-header bg-light">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="card-title mb-1">{{ $booking->package_name }}</h6>
                                            <small class="text-muted">Ref: {{ $booking->booking_reference }}</small>
                                        </div>
                                        <div class="text-end">
                                            {{-- Booking Status Badge --}}
                                            @if ($booking->status === 'confirmed')
                                                <span class="badge bg-success d-block mb-1">
                                                    <i class="fas fa-check-circle me-1"></i>Confirmed
                                                </span>
                                            @elseif ($booking->status === 'pending')
                                                <span class="badge bg-warning d-block mb-1">
                                                    <i class="fas fa-hourglass-half me-1"></i>Pending
                                                </span>
                                            @elseif ($booking->status === 'completed')
                                                <span class="badge bg-success d-block mb-1">
                                                    <i class="fas fa-flag-checkered me-1"></i>Completed
                                                </span>
                                            @elseif ($booking->status === 'cancelled')
                                                <span class="badge bg-danger d-block mb-1">
                                                    <i class="fas fa-times-circle me-1"></i>Cancelled
                                                </span>
                                            @else
                                                <span class="badge bg-secondary d-block mb-1">{{ ucfirst($booking->status) }}</span>
                                            @endif

                                            {{-- Payment Status Badge --}}
                                            @php
                                                $payment = $booking->payments()->latest()->first();
                                                $paymentStatus = $payment?->status ?? 'unpaid';
                                            @endphp
                                            @if (in_array($paymentStatus, ['paid', 'success'], true))
                                                <span class="badge bg-info">
                                                    <i class="fas fa-credit-card me-1"></i>Paid
                                                </span>
                                            @elseif ($paymentStatus === 'pending')
                                                <span class="badge bg-warning">Payment pending</span>
                                            @elseif ($paymentStatus === 'failed')
                                                <span class="badge bg-danger">Payment failed</span>
                                            @else
                                                <span class="badge bg-secondary">Unpaid</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Card Body --}}
                                <div class="card-body">
                                    {{-- Agency Information --}}
                                    <div class="mb-3 pb-3 border-bottom">
                                        <small class="text-muted">Agency</small>
                                        <p class="mb-0">{{ $booking->agency?->name ?? 'N/A' }}</p>
                                    </div>

                                    {{-- Booking Details --}}
                                    <div class="mb-3">
                                        <div class="row small">
                                            <div class="col-6 mb-2">
                                                <span class="text-muted">Travel Date</span>
                                                <p class="mb-0">{{ $booking->travel_date?->format('d M Y') ?? 'Flexible' }}</p>
                                            </div>
                                            <div class="col-6 mb-2">
                                                <span class="text-muted">Booking Date</span>
                                                <p class="mb-0">{{ $booking->created_at->format('d M Y') }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    @if (in_array($booking->status, ['pending', 'confirmed'], true))
                                        @if (session('travel_date_success'))
                                            <div class="alert alert-success py-2">{{ session('travel_date_success') }}</div>
                                        @endif
                                        <details class="mb-3 pb-3 border-bottom">
                                            <summary class="btn btn-sm btn-outline-primary w-100">Change Travel Date</summary>
                                            <form method="POST" action="{{ route('bookings.travel-date', $booking) }}"
                                                class="mt-2">
                                                @csrf
                                                @method('PUT')
                                                <label class="form-label small">New travel date</label>
                                                <input type="date" name="travel_date" class="form-control form-control-sm"
                                                    min="{{ now()->format('Y-m-d') }}"
                                                    value="{{ $booking->travel_date?->format('Y-m-d') }}" required>
                                                <button type="submit" class="btn btn-sm btn-primary w-100 mt-2">
                                                    Save New Date
                                                </button>
                                            </form>
                                        </details>
                                    @endif

                                    @if ($booking->modifications->isNotEmpty())
                                        <div class="mb-3 pb-3 border-bottom">
                                            <small class="text-muted">Recent changes</small>
                                            @foreach ($booking->modifications->take(3) as $modification)
                                                <p class="mb-1">
                                                    {{ ucwords(str_replace('_', ' ', $modification->action)) }}
                                                    <span class="text-muted">
                                                        · {{ $modification->created_at?->format('d M Y H:i') }}
                                                    </span>
                                                </p>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if (!empty($booking->travellers))
                                        <div class="mb-3 pb-3 border-bottom">
                                            <small class="text-muted">Travellers</small>
                                            @foreach ($booking->travellers as $traveller)
                                                <p class="mb-1">
                                                    {{ $traveller['full_name'] }}
                                                    <span class="text-muted">· {{ $traveller['age'] }} · {{ ucfirst($traveller['gender']) }}</span>
                                                </p>
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Amount Information --}}
                                    <div class="mb-3 pb-3 border-bottom">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">Total Amount</small>
                                            <strong class="text-primary">
                                                {{ number_format(max($booking->amount - $booking->discount_amount, 0), 2) }}
                                                {{ $booking->currency ?? 'BDT' }}
                                            </strong>
                                        </div>
                                        @if ($booking->discount_amount > 0)
                                            <small class="text-success">
                                                ({{ number_format($booking->discount_amount, 2) }} discount applied)
                                            </small>
                                        @endif
                                    </div>

                                    @if ($booking->status === 'cancelled')
                                        <div class="mb-3 pb-3 border-bottom">
                                            <small class="text-muted">Cancellation</small>
                                            @if ($booking->cancellation_reason)
                                                <p class="mb-1">{{ $booking->cancellation_reason }}</p>
                                            @endif
                                            @if ($booking->refund_status)
                                                <span class="badge bg-info">
                                                    Refund {{ ucfirst($booking->refund_status) }}
                                                    @if ($booking->refund_amount)
                                                        · {{ number_format($booking->refund_amount, 2) }} BDT
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                {{-- Card Footer with Actions --}}
                                <div class="card-footer bg-light">
                                    <div class="d-grid gap-2">
                                        @if ($payment && $payment->isPaid())
                                            {{-- If payment is completed, show payment details link --}}
                                            <a href="{{ route('payment.show', $payment->id) }}" class="btn btn-sm btn-primary">
                                                <i class="fas fa-receipt me-1"></i>View Payment Details
                                            </a>
                                        @elseif (!in_array($booking->status, ['cancelled', 'completed'], true))
                                            {{-- If no payment or unpaid, show process payment link --}}
                                            <a href="{{ route('payment.checkout', $booking->id) }}" class="btn btn-sm btn-success">
                                                <i class="fas fa-credit-card me-1"></i>Process Payment
                                            </a>
                                        @endif

                                        @if (in_array($booking->status, ['pending', 'confirmed'], true))
                                            <details>
                                                <summary class="btn btn-sm btn-outline-danger w-100">
                                                    Cancel Booking
                                                </summary>
                                                <form method="POST" action="{{ route('bookings.cancel', $booking) }}"
                                                    class="mt-2 text-start">
                                                    @csrf
                                                    @method('PUT')
                                                    <label class="form-label small">Cancellation reason</label>
                                                    <textarea name="cancellation_reason" class="form-control form-control-sm"
                                                        rows="2" minlength="5" maxlength="500" required
                                                        placeholder="Why are you cancelling?"></textarea>
                                                    <button type="submit" class="btn btn-sm btn-danger w-100 mt-2">
                                                        Confirm Cancellation
                                                    </button>
                                                </form>
                                            </details>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection

<style>
    .my-bookings-page {
        min-height: 80vh;
        background-color: #f8f9fa;
    }

    .booking-card {
        transition: transform 0.2s, box-shadow 0.2s;
        border: none;
    }

    .booking-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1) !important;
    }

    .booking-card .card-header {
        border-bottom: 1px solid #dee2e6;
    }

    .booking-card .card-footer {
        border-top: 1px solid #dee2e6;
    }
</style>
