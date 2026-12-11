@extends('layouts.admin')

@section('title', 'Booking')
@section('page-title', 'Booking Details')

@section('content')
<div class="tn-card">
    <div class="tn-card-header">
        <h3>Booking {{ $booking->booking_reference }}</h3>
    </div>
    <div class="p-3">
        <dl class="row">
            <dt class="col-sm-3">Customer</dt>
            <dd class="col-sm-9">{{ $booking->user?->name ?? 'Guest' }}</dd>

            <dt class="col-sm-3">Agency</dt>
            <dd class="col-sm-9">{{ $booking->agency?->name ?? $booking->package?->agency?->name ?? '-' }}</dd>

            <dt class="col-sm-3">Package</dt>
            <dd class="col-sm-9">{{ $booking->package?->name ?? $booking->package_name ?? '-' }}</dd>

            <dt class="col-sm-3">Travel Date</dt>
            <dd class="col-sm-9">{{ $booking->travel_date?->format('M d, Y') ?? '-' }}</dd>

            <dt class="col-sm-3">Amount</dt>
            <dd class="col-sm-9">{{ number_format($booking->amount,2) }} {{ $booking->currency }}</dd>

            <dt class="col-sm-3">Status</dt>
            <dd class="col-sm-9">{{ ucfirst($booking->status) }}</dd>

            @if ($booking->status === 'cancelled')
                <dt class="col-sm-3">Cancellation</dt>
                <dd class="col-sm-9">
                    {{ $booking->cancelled_at?->format('M d, Y H:i') ?? '-' }}
                    @if ($booking->cancellation_reason)
                        <br>{{ $booking->cancellation_reason }}
                    @endif
                </dd>

                @if ($booking->refund_status)
                    <dt class="col-sm-3">Refund</dt>
                    <dd class="col-sm-9">
                        <span class="tn-badge tn-badge-{{ $booking->refund_status === 'refunded' ? 'success' : 'warning' }}">
                            {{ ucfirst($booking->refund_status) }}
                        </span>
                        @if ($booking->refund_amount)
                            — {{ number_format($booking->refund_amount, 2) }} {{ $booking->currency }}
                        @endif
                        @if ($booking->refunded_at)
                            <br>Refunded: {{ $booking->refunded_at->format('M d, Y H:i') }}
                        @endif
                        @if (config('services.shurjopay.refund_enabled'))
                            <br><small class="text-muted-tn">Live gateway refund processing is enabled.</small>
                        @else
                            <br><small class="text-muted-tn">Gateway refund processing is disabled; status is recorded manually.</small>
                        @endif
                        <form method="POST" action="{{ route('admin.bookings.refund', $booking) }}"
                            class="d-flex gap-2 mt-3 align-items-center">
                            @csrf
                            @method('PUT')
                            <select name="refund_status" class="tn-form-control" style="max-width:150px;">
                                @foreach (['requested', 'approved', 'rejected', 'refunded'] as $status)
                                    <option value="{{ $status }}" @selected($booking->refund_status === $status)>
                                        {{ ucfirst($status) }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="number" name="refund_amount" class="tn-form-control"
                                style="max-width:150px;" min="0" step="0.01"
                                value="{{ $booking->refund_amount }}">
                            <button type="submit" class="btn-outline-tn">Update Refund</button>
                        </form>
                    </dd>
                @endif
            @endif

            <dt class="col-sm-3">Modification History</dt>
            <dd class="col-sm-9">
                @forelse ($booking->modifications as $modification)
                    <div class="border-bottom pb-2 mb-2">
                        <strong>{{ ucwords(str_replace('_', ' ', $modification->action)) }}</strong>
                        — {{ ucfirst($modification->actor_type) }}
                        @if ($modification->created_at)
                            <span class="text-muted">· {{ $modification->created_at->format('M d, Y H:i') }}</span>
                        @endif
                        @if ($modification->reason)
                            <br>Reason: {{ $modification->reason }}
                        @endif
                        @if ($modification->before_values || $modification->after_values)
                            <br><small class="text-muted">
                                {{ json_encode($modification->before_values) }}
                                →
                                {{ json_encode($modification->after_values) }}
                            </small>
                        @endif
                    </div>
                @empty
                    <span class="text-muted">No modifications recorded.</span>
                @endforelse
            </dd>

            <dt class="col-sm-3">Travellers</dt>
            <dd class="col-sm-9">
                @forelse ($booking->travellers ?? [] as $traveller)
                    <div class="border-bottom pb-2 mb-2">
                        <strong>{{ $traveller['full_name'] }}</strong>
                        — Age {{ $traveller['age'] }}, {{ ucfirst($traveller['gender']) }}
                        @if (!empty($traveller['phone']))
                            <br>Phone: {{ $traveller['phone'] }}
                        @endif
                        @if (!empty($traveller['passport_no']))
                            <br>ID/Passport: {{ $traveller['passport_no'] }}
                        @endif
                        @if (!empty($traveller['special_requirements']))
                            <br>Requirements: {{ $traveller['special_requirements'] }}
                        @endif
                    </div>
                @empty
                    <span class="text-muted">No traveller details saved.</span>
                @endforelse
            </dd>

            <dt class="col-sm-3">Created At</dt>
            <dd class="col-sm-9">{{ $booking->created_at?->format('M d, Y H:i') }}</dd>
        </dl>

        <a href="{{ route('admin.bookings') }}" class="btn-outline-tn">Back to bookings</a>
    </div>
</div>
@endsection
