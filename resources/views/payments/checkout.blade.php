@extends('layouts.app')

@section('title', 'Complete Payment')

@section('content')
    <section class="payment-page">
        <div class="container">
            <div class="payment-header">
                <div>
                    <span class="section-tag">Secure checkout</span>
                    <h1 class="payment-title">Confirm and pay</h1>
                    <p class="payment-subtitle">Complete your booking with a secure payment powered by ShurjoPay.</p>
                </div>
            </div>

            @if (session('success'))
                <div class="payment-alert success">{{ session('success') }}</div>
            @endif

            @if ($errors->has('payment'))
                <div class="payment-alert error">{{ $errors->first('payment') }}</div>
            @endif

            @php
                $travellers = old('travellers', $booking->travellers ?? [
                    [
                        'full_name' => '',
                        'age' => '',
                        'gender' => '',
                        'phone' => '',
                        'passport_no' => '',
                        'special_requirements' => '',
                    ],
                ]);
            @endphp

            <div class="payment-card mb-4">
                <h3>Traveller Details</h3>
                @if (session('travellers_success'))
                    <div class="payment-alert success">{{ session('travellers_success') }}</div>
                @endif

                <form method="POST" action="{{ route('bookings.travellers', $booking) }}" id="travellers-form">
                    @csrf
                    @method('PUT')
                    <div id="traveller-list">
                        @foreach ($travellers as $index => $traveller)
                            <div class="traveller-entry border rounded p-3 mb-3" data-traveller-entry>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <strong>Traveller {{ $index + 1 }}</strong>
                                    @if ($index > 0)
                                        <button type="button" class="btn-outline-tn btn-sm-tn" data-remove-traveller>
                                            Remove
                                        </button>
                                    @endif
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Full name</label>
                                        <input type="text" class="form-control" name="travellers[{{ $index }}][full_name]"
                                            value="{{ $traveller['full_name'] ?? '' }}" maxlength="255" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Age</label>
                                        <input type="number" class="form-control" name="travellers[{{ $index }}][age]"
                                            value="{{ $traveller['age'] ?? '' }}" min="1" max="120" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Gender</label>
                                        <select class="form-control" name="travellers[{{ $index }}][gender]" required>
                                            <option value="">Select</option>
                                            @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                                                <option value="{{ $value }}"
                                                    @selected(($traveller['gender'] ?? '') === $value)>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone</label>
                                        <input type="text" class="form-control" name="travellers[{{ $index }}][phone]"
                                            value="{{ $traveller['phone'] ?? '' }}" maxlength="30">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Passport/National ID</label>
                                        <input type="text" class="form-control" name="travellers[{{ $index }}][passport_no]"
                                            value="{{ $traveller['passport_no'] ?? '' }}" maxlength="100">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Special requirements</label>
                                        <textarea class="form-control" name="travellers[{{ $index }}][special_requirements]"
                                            rows="2" maxlength="500">{{ $traveller['special_requirements'] ?? '' }}</textarea>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @error('travellers')
                        <div class="payment-alert error">{{ $message }}</div>
                    @enderror

                    <div class="d-flex gap-2">
                        <button type="button" class="btn-outline-tn" id="add-traveller">
                            <i class="fas fa-plus me-1"></i>Add Traveller
                        </button>
                        <button type="submit" class="btn-primary">Save Traveller Details</button>
                    </div>
                </form>
            </div>

            <div class="payment-grid">
                @php
                    $bkashEnabled = getSetting('payment_bkash_enabled', '1') === '1';
                    $nagadEnabled = getSetting('payment_nagad_enabled', '1') === '1';
                    $rocketEnabled = getSetting('payment_rocket_enabled', '1') === '1';
                    $cardEnabled = getSetting('payment_card_enabled', '1') === '1';
                    $availableMethods = [];

                    if ($bkashEnabled) {
                        $availableMethods[] = 'bkash';
                    }
                    if ($nagadEnabled) {
                        $availableMethods[] = 'nagad';
                    }
                    if ($rocketEnabled) {
                        $availableMethods[] = 'rocket';
                    }
                    if ($cardEnabled) {
                        $availableMethods[] = 'card';
                    }

                    if (!app()->environment('production')) {
                        $availableMethods[] = 'demo';
                    }

                    $defaultMethod = $availableMethods[0] ?? null;
                @endphp

                <div class="payment-card">
                    <h3>Booking Summary</h3>
                    <div class="payment-summary">
                        <div class="summary-row">
                            <span>Booking Ref</span>
                            <strong>{{ $booking->booking_reference }}</strong>
                        </div>
                        <div class="summary-row">
                            <span>Package</span>
                            <strong>{{ $booking->package_name }}</strong>
                        </div>
                        <div class="summary-row">
                            <span>Travel Date</span>
                            <strong>{{ $booking->travel_date?->format('M d, Y') ?? 'Flexible' }}</strong>
                        </div>
                        <div class="summary-row">
                            <span>Status</span>
                            <strong class="status-pill {{ $booking->status === 'confirmed' ? 'success' : 'warning' }}">
                                {{ ucfirst($booking->status) }}
                            </strong>
                        </div>
                    </div>

                    <div class="price-breakdown">
                        <div class="summary-row">
                            <span>Package subtotal</span>
                            <strong>{{ number_format($booking->base_amount, 2) }} {{ $booking->currency }}</strong>
                        </div>
                        @if ($booking->seasonal_adjustment > 0)
                            <div class="summary-row">
                                <span>Seasonal adjustment</span>
                                <strong>+{{ number_format($booking->seasonal_adjustment, 2) }} {{ $booking->currency }}</strong>
                            </div>
                        @endif
                        @if ($booking->group_discount > 0)
                            <div class="summary-row">
                                <span>Group discount</span>
                                <strong>-{{ number_format($booking->group_discount, 2) }} {{ $booking->currency }}</strong>
                            </div>
                        @endif
                        <div class="summary-row">
                            <span>Service fee</span>
                            <strong>{{ number_format($booking->service_fee, 2) }} {{ $booking->currency }}</strong>
                        </div>
                        <div class="summary-row">
                            <span>Tax</span>
                            <strong>{{ number_format($booking->tax_amount, 2) }} {{ $booking->currency }}</strong>
                        </div>
                        <div class="summary-row">
                            <span>Coupon discount</span>
                            <strong>-{{ number_format($booking->discount_amount, 2) }} {{ $booking->currency }}</strong>
                        </div>
                        @if ($booking->coupon_code)
                            <div class="summary-row">
                                <span>Coupon</span>
                                <strong class="coupon-pill"><i class="fas fa-tag"></i>{{ $booking->coupon_code }}</strong>
                            </div>
                        @endif
                        <div class="summary-total">
                            <span>Total</span>
                            <strong>{{ number_format(max($booking->amount - $booking->discount_amount, 0), 2) }}
                                {{ $booking->currency }}</strong>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('bookings.coupon', $booking) }}" class="payment-coupon">
                        @csrf
                        @method('PUT')
                        <label class="coupon-label" for="coupon_code">Have a coupon?</label>
                        <div class="coupon-row">
                            <input id="coupon_code" type="text" name="coupon_code" class="coupon-input"
                                value="{{ old('coupon_code', $booking->coupon_code) }}" placeholder="Enter code">
                            <button class="btn-outline-tn" type="submit">Apply</button>
                            @if ($booking->coupon_code)
                                <button class="btn-outline-tn" type="submit" name="coupon_code"
                                    value="">Remove</button>
                            @endif
                        </div>
                        @if (session('coupon_success'))
                            <div class="payment-alert success" style="margin-top:0.75rem;">{{ session('coupon_success') }}
                            </div>
                        @endif
                        @error('coupon_code')
                            <div class="payment-alert error" style="margin-top:0.75rem;">{{ $message }}</div>
                        @enderror
                    </form>

                    @if ($latestPayment)
                        <div class="payment-history">
                            <div class="summary-row">
                                <span>Last Attempt</span>
                                <strong>{{ $latestPayment->created_at->format('M d, Y H:i') }}</strong>
                            </div>
                            <div class="summary-row">
                                <span>Status</span>
                                <strong
                                    class="status-pill {{ $latestPayment->isPaid() ? 'success' : 'warning' }}">
                                    {{ ucfirst($latestPayment->status) }}
                                </strong>
                            </div>
                            @if ($latestPayment->status === 'failed')
                                <div class="payment-note" style="margin-top:0.75rem;">
                                    <i class="fas fa-rotate-right"></i>
                                    You can retry the payment with another method.
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="payment-card">
                    <h3>Select Payment Method</h3>
                    @if (count($availableMethods))
                        <form method="POST" action="{{ route('payment.initiate') }}" class="payment-form" data-payment-form>
                            @csrf
                            <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                            <input type="hidden" name="payment_method" value="{{ $defaultMethod }}" data-payment-method>

                            <div class="payment-methods">
                                @foreach ($availableMethods as $method)
                                    <button type="button"
                                        class="method-button {{ $defaultMethod === $method ? 'active' : '' }}"
                                        data-method="{{ $method }}">
                                        <span class="method-label">
                                            {{ ['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'card' => 'Visa / Mastercard', 'demo' => 'Demo Payment'][$method] }}
                                        </span>
                                        <span class="method-tag {{ $method === 'demo' || $method === 'card' ? 'card' : $method }}">
                                            {{ $method === 'demo' ? 'Local' : ($method === 'card' ? 'Card Payment' : 'Mobile Banking') }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>

                            <div class="payment-note">
                                <i class="fas fa-lock"></i>
                                Payments are processed via ShurjoPay
                                {{ config('services.shurjopay.sandbox') ? 'sandbox' : 'gateway' }}.
                            </div>
                            @if (!app()->environment('production'))
                                <div class="payment-note">
                                    <i class="fas fa-flask"></i>
                                    Demo Payment completes instantly without contacting the gateway.
                                </div>
                            @endif

                            <button type="submit" class="btn-primary payment-submit">
                                Pay {{ number_format(max($booking->amount - $booking->discount_amount, 0), 2) }}
                                {{ $booking->currency }}
                            </button>
                        </form>
                    @else
                        <div class="payment-alert error">
                            Online payments are temporarily unavailable. Please contact us for assistance.
                        </div>
                    @endif

                    @if (!app()->environment('production'))
                        <div class="payment-divider mt-4 mb-4">
                            <span>Development only</span>
                        </div>

                        <div class="payment-methods-simple">
                            <form method="POST" action="{{ route('payment.process') }}" class="simple-payment-form w-100">
                                @csrf
                                <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                                <input type="hidden" name="payment_method" value="direct">

                                <div class="alert alert-info mb-3">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Local quick payment:</strong> this bypasses the payment gateway.
                                </div>

                                <button type="submit" class="btn btn-outline-success w-100">
                                    <i class="fas fa-check-circle me-2"></i>
                                    Complete Test Payment
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        const methodButtons = document.querySelectorAll('[data-method]');
        const methodInput = document.querySelector('[data-payment-method]');
        const couponInput = document.getElementById('coupon_code');
        const travellerList = document.getElementById('traveller-list');
        const addTravellerButton = document.getElementById('add-traveller');

        const renumberTravellers = () => {
            const entries = [...travellerList.querySelectorAll('[data-traveller-entry]')];
            entries.forEach((entry, index) => {
                entry.querySelector('strong').textContent = `Traveller ${index + 1}`;
                entry.querySelectorAll('input, select, textarea').forEach((field) => {
                    field.name = field.name.replace(/travellers\[\d+\]/, `travellers[${index}]`);
                });
            });
        };

        travellerList?.addEventListener('click', (event) => {
            const removeButton = event.target.closest('[data-remove-traveller]');
            if (!removeButton) return;
            removeButton.closest('[data-traveller-entry]').remove();
            renumberTravellers();
        });

        addTravellerButton?.addEventListener('click', () => {
            if (travellerList.children.length >= 20) return;
            const index = travellerList.children.length;
            const template = travellerList.firstElementChild.cloneNode(true);
            template.querySelectorAll('input, textarea').forEach((field) => {
                field.value = '';
                field.name = field.name.replace(/travellers\[\d+\]/, `travellers[${index}]`);
            });
            template.querySelectorAll('select').forEach((field) => {
                field.value = '';
                field.name = field.name.replace(/travellers\[\d+\]/, `travellers[${index}]`);
            });
            const existingRemove = template.querySelector('[data-remove-traveller]');
            if (!existingRemove) {
                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'btn-outline-tn btn-sm-tn';
                removeButton.dataset.removeTraveller = '';
                removeButton.textContent = 'Remove';
                template.querySelector('.d-flex').appendChild(removeButton);
            }
            travellerList.appendChild(template);
            renumberTravellers();
        });

        methodButtons.forEach((button) => {
            button.addEventListener('click', () => {
                methodButtons.forEach((btn) => btn.classList.remove('active'));
                button.classList.add('active');
                methodInput.value = button.dataset.method;
            });
        });

        if (couponInput) {
            couponInput.addEventListener('input', () => {
                couponInput.value = couponInput.value.toUpperCase();
            });
        }
    </script>
@endsection
