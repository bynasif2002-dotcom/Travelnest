<?php

namespace App\Http\Controllers;

use App\Jobs\SendPaymentConfirmationJob;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Services\Payments\SSLCommerzService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    private SSLCommerzService $sslCommerz;

    public function __construct(SSLCommerzService $sslCommerz)
    {
        $this->sslCommerz = $sslCommerz;
    }

    public function checkout(Booking $booking)
    {
        $this->authorizeBooking($booking);

        if (in_array($booking->status, ['cancelled', 'completed'], true)) {
            return redirect()->route('user.bookings.index')
                ->withErrors(['payment' => 'Payment is unavailable for this booking.']);
        }

        $latestPayment = $booking->payments()->latest()->first();

        return view('payments.checkout', compact('booking', 'latestPayment'));
    }

    public function initiatePayment(Request $request)
    {
        $data = $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'payment_method' => ['required', 'string', 'in:bkash,nagad,rocket,card,demo,direct'],
        ]);

        $booking = Booking::findOrFail($data['booking_id']);
        $this->authorizeBooking($booking);
        if ($redirect = $this->paymentUnavailableRedirect($booking)) {
            return $redirect;
        }
        if (!$this->paymentMethodIsEnabled($data['payment_method'])) {
            return back()->withErrors(['payment' => 'This payment method is currently unavailable.']);
        }

        $amount = max($booking->amount - $booking->discount_amount, 0);
        $transactionId = 'TN' . now()->format('YmdHis') . Str::upper(Str::random(6));

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'booking_id' => $booking->id,
            'amount' => $amount,
            'currency' => $booking->currency ?? config('app.currency', 'BDT'),
            'payment_method' => $data['payment_method'],
            'transaction_id' => $transactionId,
            'status' => 'pending',
        ]);

        if ($data['payment_method'] === 'demo' && !app()->environment('production')) {
            $this->logGateway($payment, 'demo', 'request', ['note' => 'Local demo payment']);
            $payment->update([
                'status' => 'paid',
                'paid_at' => now(),
                'gateway_response' => ['demo' => true],
            ]);
            $this->confirmBookingUnlessClosed($booking);
            app(\App\Services\AdminNotificationService::class)
                ->paymentPaid($booking->booking_reference, $payment->id, (float) $payment->amount);
            $this->sendConfirmationEmail($payment);

            return redirect()->route('payment.checkout', $booking->id)
                ->with('success', 'Payment completed successfully (demo).');
        }

        $this->logGateway($payment, 'initiate', 'request', [
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'method' => $payment->payment_method,
        ]);
        $gatewayResponse = $this->createSSLCommerzPayment($request, $booking, $payment);
        $this->logGateway($payment, 'initiate', 'response', $gatewayResponse);
        $payment->update(['gateway_response' => $gatewayResponse]);

        Log::info('Payment initiation response', [
            'transaction_id' => $transactionId,
            'response' => $gatewayResponse,
        ]);

        $redirectUrl = $gatewayResponse['GatewayPageURL'] ?? $gatewayResponse['redirectGatewayURL'] ?? null;
        if (!$redirectUrl) {
            if ($this->shouldFallbackToLocalPayment($data['payment_method'])) {
                return $this->completeLocalPayment($booking, $request, $payment, $data['payment_method'], 'Payment completed successfully.');
            }

            $payment->update(['status' => 'failed']);
            return back()->withErrors(['payment' => 'Unable to initiate payment. Please try again.']);
        }

        return redirect()->away($redirectUrl);
    }

    public function success(Request $request)
    {
        return $this->handleGatewayCallback($request, 'success');
    }

    public function fail(Request $request)
    {
        return $this->handleGatewayCallback($request, 'failed');
    }

    public function cancel(Request $request)
    {
        return $this->handleGatewayCallback($request, 'cancelled');
    }

    public function ipn(Request $request)
    {
        return $this->handleGatewayCallback($request, 'ipn');
    }

    public function invoice(Payment $payment)
    {
        $payment->loadMissing(['booking', 'user']);
        $this->authorizeBooking($payment->booking);

        $pdf = Pdf::loadView('payments.invoice', [
            'payment' => $payment,
            'booking' => $payment->booking,
            'user' => $payment->user,
        ]);

        return $pdf->download("invoice-{$payment->transaction_id}.pdf");
    }

    /**
     * Simple payment processing for non-gateway payments
     * This is a simplified payment flow without complex gateway callbacks
     * Updates payment status to 'paid' and booking status to 'confirmed'
     */
    public function process(Request $request)
    {
        // Validate request data
        $data = $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'payment_method' => ['required', 'string', 'in:card,bank,cash,demo,direct,bkash,nagad,rocket'],
        ]);

        // Find booking and verify user authorization
        $booking = Booking::findOrFail($data['booking_id']);
        $this->authorizeBooking($booking);
        if ($redirect = $this->paymentUnavailableRedirect($booking)) {
            return $redirect;
        }
        if (!$this->paymentMethodIsEnabled($data['payment_method'])) {
            return back()->withErrors(['payment' => 'This payment method is currently unavailable.']);
        }

        // Check if booking already has a confirmed payment
        $existingPayment = $booking->payments()
            ->where('status', 'paid')
            ->first();

        if ($existingPayment) {
            return redirect()->route('payment.show', $existingPayment->id)
                ->with('info', 'Payment already completed for this booking.');
        }

        // Calculate final amount after discount
        $amount = max($booking->amount - $booking->discount_amount, 0);

        // Create payment record with unique transaction ID
        $transactionId = 'TN' . now()->format('YmdHis') . Str::upper(Str::random(6));

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'booking_id' => $booking->id,
            'amount' => $amount,
            'currency' => $booking->currency ?? config('app.currency', 'BDT'),
            'payment_method' => $data['payment_method'],
            'transaction_id' => $transactionId,
            'reference_no' => 'REF' . now()->format('YmdHis') . Str::upper(Str::random(4)),
            'status' => 'paid',
            'paid_at' => now(),  // Record payment timestamp
        ]);

        // Update booking status to confirmed
        $this->confirmBookingUnlessClosed($booking);

        // Log the payment for record-keeping
        $this->logGateway($payment, 'simple_payment', 'success', [
            'method' => $data['payment_method'],
            'amount' => $amount,
            'booking_ref' => $booking->booking_reference,
        ]);

        // Send payment confirmation email
        $this->sendConfirmationEmail($payment);
        app(\App\Services\AdminNotificationService::class)
            ->paymentPaid($booking->booking_reference, $payment->id, (float) $payment->amount);

        // Redirect to payment details page
        return redirect()->route('payment.show', $payment->id)
            ->with('success', 'Payment processed successfully. Your booking is confirmed!');
    }

    /**
     * Display payment details page
     * Shows all payment and booking information to the user
     */
    public function show(Payment $payment)
    {
        // Load relationships
        $payment->loadMissing(['booking', 'booking.package', 'booking.agency', 'user']);

        // Verify user authorization
        $this->authorizeBooking($payment->booking);

        return view('payments.show', compact('payment'));
    }

    private function handleGatewayCallback(Request $request, string $type)
    {
        $transactionId = $request->input('tran_id')
            ?? $request->input('order_id')
            ?? $request->input('sp_order_id')
            ?? $request->input('order')
            ?? $request->input('orderID');
        $payment = Payment::where('transaction_id', $transactionId)->first();

        if (!$payment) {
            Log::warning('Payment callback without matching transaction', [
                'type' => $type,
                'payload' => $request->all(),
            ]);
            return redirect('/')->withErrors(['payment' => 'Payment record not found.']);
        }

        return DB::transaction(function () use ($request, $type, $payment) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->isPaid()) {
                return $type === 'ipn'
                    ? response('OK')
                    : redirect()->route('payment.checkout', $payment->booking_id)
                        ->with('success', 'Payment already confirmed.');
            }

            $payment->update([
                'gateway_response' => array_merge($payment->gateway_response ?? [], [
                    'callback_type' => $type,
                    'payload' => $request->all(),
                ]),
            ]);
            $this->logGateway($payment, 'callback', 'request', [
                'type' => $type,
                'payload' => $request->all(),
            ]);

            if ($type === 'failed' || $type === 'cancelled') {
                $payment->update(['status' => $type]);
                return redirect()->route('payment.checkout', $payment->booking_id)
                    ->withErrors(['payment' => 'Payment was not completed. Please try again.']);
            }

            $validationId = $request->input('val_id');
            if (!$validationId) {
                $payment->update([
                    'status' => 'failed',
                    'gateway_response' => array_merge($payment->gateway_response ?? [], [
                        'validation_failed' => ['missing_val_id' => true],
                    ]),
                ]);
                return $type === 'ipn'
                    ? response('INVALID', 400)
                    : redirect()->route('payment.checkout', $payment->booking_id)
                        ->withErrors(['payment' => 'Payment verification failed.']);
            }

            $validation = $this->verifySSLCommerzPayment($validationId) ?? [];
            $this->logGateway($payment, 'verify', 'response', $validation);

            $statusText = strtolower((string) ($validation['status'] ?? ''));
            $isValid = in_array($statusText, ['valid', 'validated'], true);
            $amountMatches = isset($validation['amount'])
                ? abs(round((float) $validation['amount'], 2) - round((float) $payment->amount, 2)) < 0.001
                : true;
            $currencyMatches = isset($validation['currency'])
                ? strtoupper((string) $validation['currency']) === strtoupper($payment->currency)
                : true;

            if (!$isValid || !$amountMatches || !$currencyMatches) {
                $payment->update([
                    'status' => 'failed',
                    'gateway_response' => array_merge($payment->gateway_response ?? [], [
                        'validation_failed' => [
                            'is_valid' => $isValid,
                            'amount_matches' => $amountMatches,
                            'currency_matches' => $currencyMatches,
                        ],
                    ]),
                ]);
                return $type === 'ipn'
                    ? response('INVALID', 400)
                    : redirect()->route('payment.checkout', $payment->booking_id)
                        ->withErrors(['payment' => 'Payment verification failed.']);
            }

            $payment->update([
                'status' => 'paid',
                'paid_at' => now(),
                'gateway_response' => array_merge($payment->gateway_response ?? [], ['validation' => $validation]),
            ]);

            app(\App\Services\AdminNotificationService::class)
                ->paymentPaid(
                    $payment->booking->booking_reference,
                    $payment->id,
                    (float) $payment->amount
                );

            $this->confirmBookingUnlessClosed($payment->booking);
            $this->sendConfirmationEmail($payment);

            return $type === 'ipn'
                ? response('OK')
                : redirect()->route('payment.checkout', $payment->booking_id)
                    ->with('success', 'Payment completed successfully.');
        });
    }

    private function createSSLCommerzPayment(Request $request, Booking $booking, Payment $payment): array
    {
        $payload = [
            'store_id' => config('services.sslcommerz.store_id'),
            'store_passwd' => config('services.sslcommerz.store_password'),
            'total_amount' => $payment->amount,
            'currency' => $payment->currency,
            'tran_id' => $payment->transaction_id,
            'success_url' => route('payment.success'),
            'fail_url' => route('payment.fail'),
            'cancel_url' => route('payment.cancel'),
            'ipn_url' => route('payment.ipn'),
            'cus_name' => $request->user()->name,
            'cus_phone' => $request->user()->phone ?? '01700000000',
            'cus_email' => $request->user()->email,
            'cus_add1' => 'Dhaka',
            'cus_city' => 'Dhaka',
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'product_name' => $booking->package_name,
            'product_category' => 'Tour Package',
            'product_profile' => 'general',
            'value_a' => $payment->payment_method,
        ];

        $this->logGateway($payment, 'initiate', 'request', $payload);

        return $this->sslCommerz->initiatePayment($payload) ?? [];
    }

    private function verifySSLCommerzPayment(string $validationId): ?array
    {
        $this->logGateway(null, 'verify', 'request', ['val_id' => $validationId]);
        return $this->sslCommerz->verifyPayment($validationId);
    }

    private function authorizeBooking(Booking $booking): void
    {
        $user = auth()->user();
        $isAdmin = $user && (($user->role ?? null) === 'admin' || ($user->is_admin ?? false));

        if (!$isAdmin && $booking->user_id !== auth()->id()) {
            abort(403);
        }
    }

    private function paymentUnavailableRedirect(Booking $booking): ?RedirectResponse
    {
        if (in_array($booking->status, ['cancelled', 'completed'], true)) {
            return redirect()->route('user.bookings.index')
                ->withErrors(['payment' => 'Payment is unavailable for this booking.']);
        }

        return null;
    }

    private function paymentMethodIsEnabled(string $method): bool
    {
        if (in_array($method, ['demo', 'direct'], true)) {
            return !app()->environment('production');
        }

        $setting = match ($method) {
            'bkash' => 'payment_bkash_enabled',
            'nagad' => 'payment_nagad_enabled',
            'rocket' => 'payment_rocket_enabled',
            'card' => 'payment_card_enabled',
            default => null,
        };

        return $setting !== null && getSetting($setting, '1') === '1';
    }

    private function confirmBookingUnlessClosed(Booking $booking): void
    {
        if (in_array($booking->status, ['cancelled', 'completed'], true)) {
            Log::warning('A payment completed for a closed booking; manual review is required.', [
                'booking_id' => $booking->id,
                'booking_reference' => $booking->booking_reference,
            ]);

            return;
        }

        $booking->update(['status' => 'confirmed']);
    }

    private function sendConfirmationEmail(Payment $payment): void
    {
        SendPaymentConfirmationJob::dispatch($payment->id);
    }

    private function shouldFallbackToLocalPayment(string $paymentMethod): bool
    {
        return in_array($paymentMethod, ['demo', 'direct'], true);
    }

    private function completeLocalPayment(Booking $booking, Request $request, Payment $payment, string $paymentMethod, string $message)
    {
        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'gateway_response' => [
                'local_fallback' => true,
                'payment_method' => $paymentMethod,
                'reason' => 'Gateway credentials or checkout URL unavailable.',
            ],
        ]);

        $this->confirmBookingUnlessClosed($booking);

        $this->logGateway($payment, 'local_payment', 'success', [
            'method' => $paymentMethod,
            'amount' => $payment->amount,
            'booking_ref' => $booking->booking_reference,
        ]);

        $this->sendConfirmationEmail($payment);

        app(\App\Services\AdminNotificationService::class)
            ->paymentPaid($booking->booking_reference, $payment->id, (float) $payment->amount);

        return redirect()->route('payment.show', $payment->id)->with('success', $message);
    }

    private function logGateway(?Payment $payment, string $type, string $direction, ?array $payload = null): void
    {
        try {
            PaymentLog::create([
                'payment_id' => $payment?->id,
                'type' => $type,
                'direction' => $direction,
                'payload' => $payload,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Payment log failed', [
                'type' => $type,
                'direction' => $direction,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
