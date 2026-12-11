<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Package;
use App\Models\PackageAvailability;
use App\Models\PaymentLog;
use App\Services\Payments\ShurjoPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminBookingController extends Controller
{
    private ShurjoPayService $shurjoPay;

    public function __construct(ShurjoPayService $shurjoPay)
    {
        $this->shurjoPay = $shurjoPay;
    }

    private const STATUS_TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['completed', 'cancelled'],
        'cancelled' => [],
        'completed' => [],
    ];

    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $agencyId = $request->string('agency')->trim()->toString();
        $date = $request->date('date');

        $bookings = Booking::with(['user', 'agency', 'package', 'payments'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('booking_reference', 'like', "%{$search}%")
                        ->orWhere('package_name', 'like', "%{$search}%");
                })->orWhereHas('user', function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status && $status !== 'all', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($agencyId && $agencyId !== 'all', function ($query) use ($agencyId) {
                $query->where('agency_id', $agencyId);
            })
            ->when($date, function ($query) use ($date) {
                $query->whereDate('travel_date', $date);
            })
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $agencies = Agency::orderBy('name')->get();

        $statusCounts = Booking::query()
            ->selectRaw("status, count(*) as total")
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalCount = Booking::query()->count();

        return view('admin.bookings', [
            'bookings' => $bookings,
            'agencies' => $agencies,
            'search' => $search,
            'statusFilter' => $status ?: 'all',
            'agencyFilter' => $agencyId ?: 'all',
            'dateFilter' => $date?->format('Y-m-d'),
            'statusCounts' => $statusCounts,
            'totalCount' => $totalCount,
        ]);
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,pending,cancelled,completed'],
        ]);

        if ($booking->status === $data['status']) {
            return redirect()->route('admin.bookings')->with('success', 'Booking status is unchanged.');
        }

        if (!in_array($data['status'], self::STATUS_TRANSITIONS[$booking->status] ?? [], true)) {
            return back()->withErrors([
                'status' => 'This booking status cannot be changed to the selected status.',
            ]);
        }

        $oldStatus = $booking->status;
        $booking->update(['status' => $data['status']]);
        app(\App\Services\BookingModificationService::class)->record(
            $booking,
            'status_changed',
            ['status' => $oldStatus],
            ['status' => $data['status']]
        );

        if ($data['status'] === 'cancelled' && $booking->package_id) {
            Package::whereKey($booking->package_id)
                ->where('booked', '>', 0)
                ->decrement('booked');

            if ($booking->travel_date) {
                PackageAvailability::query()
                    ->where('package_id', $booking->package_id)
                    ->whereDate('date', $booking->travel_date->format('Y-m-d'))
                    ->where('booked', '>', 0)
                    ->decrement('booked');
            }
        }

        $message = $data['status'] === 'cancelled'
            ? 'Booking cancelled. No refund was issued automatically.'
            : 'Booking status updated.';

        return redirect()->route('admin.bookings')->with('success', $message);
    }

    public function updateRefundStatus(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'refund_status' => ['required', 'in:requested,approved,rejected,refunded'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $refundAmount = $data['refund_amount'] !== null
            ? round((float) $data['refund_amount'], 2)
            : $booking->refund_amount;

        if ($data['refund_status'] === 'refunded') {
            if ($booking->refund_status === 'refunded') {
                return redirect()->route('admin.bookings.show', $booking)
                    ->with('success', 'Refund is already recorded.');
            }

            $paidPayment = $booking->payments()
                ->whereIn('status', ['paid', 'success'])
                ->latest()
                ->first();

            if (!$paidPayment) {
                return back()->withErrors([
                    'refund_status' => 'No successful payment is available for this refund.',
                ]);
            }

            if ((float) $refundAmount > (float) $paidPayment->amount) {
                return back()->withErrors([
                    'refund_amount' => 'Refund amount cannot exceed the payment amount.',
                ]);
            }

            if ($paidPayment->refund_status === 'refunded' && $booking->refund_status === 'refunded') {
                return redirect()->route('admin.bookings.show', $booking)
                    ->with('success', 'Refund is already recorded.');
            }

            if (config('services.shurjopay.refund_enabled')) {
                $result = $this->processGatewayRefund($paidPayment, (float) $refundAmount);
                if (!$result['success']) {
                    return back()->withErrors([
                        'refund_status' => $result['message'],
                    ]);
                }
            } else {
                $paidPayment->update([
                    'refund_status' => 'manual',
                    'refunded_amount' => $refundAmount,
                    'refunded_at' => now(),
                ]);
            }
        }

        $oldRefundStatus = $booking->refund_status;
        $oldRefundAmount = $booking->refund_amount;
        $booking->update([
            'refund_status' => $data['refund_status'],
            'refund_amount' => $refundAmount,
            'refunded_at' => $data['refund_status'] === 'refunded' ? now() : null,
        ]);
        app(\App\Services\BookingModificationService::class)->record(
            $booking,
            'refund_status_changed',
            [
                'refund_status' => $oldRefundStatus,
                'refund_amount' => $oldRefundAmount,
            ],
            [
                'refund_status' => $data['refund_status'],
                'refund_amount' => $refundAmount,
            ]
        );

        app(\App\Services\AdminNotificationService::class)
            ->refundUpdated(
                $booking->booking_reference,
                $data['refund_status'],
                (float) ($refundAmount ?? 0)
            );

        return redirect()->route('admin.bookings.show', $booking)
            ->with('success', 'Refund request updated.');
    }

    private function processGatewayRefund(Payment $payment, float $refundAmount): array
    {
        try {
            $tokenData = $this->shurjoPay->getToken();
            if (!$tokenData) {
                return ['success' => false, 'message' => 'Unable to authenticate with the payment gateway.'];
            }

            $response = $this->shurjoPay->refundPayment([
                'token' => $tokenData['token'] ?? null,
                'store_id' => $tokenData['store_id'] ?? config('services.shurjopay.store_id'),
                'order_id' => $payment->transaction_id,
                'refund_amount' => $refundAmount,
                'currency' => $payment->currency,
            ]);

            PaymentLog::create([
                'payment_id' => $payment->id,
                'type' => 'refund',
                'direction' => 'request',
                'payload' => [
                    'order_id' => $payment->transaction_id,
                    'refund_amount' => $refundAmount,
                    'currency' => $payment->currency,
                ],
            ]);
            PaymentLog::create([
                'payment_id' => $payment->id,
                'type' => 'refund',
                'direction' => 'response',
                'payload' => $response,
            ]);

            $statusCode = (string) ($response['sp_code'] ?? '');
            $statusText = strtolower((string) (
                $response['transaction_status']
                ?? $response['status']
                ?? ''
            ));
            $success = in_array($statusCode, ['000', '00'], true)
                || in_array($statusText, ['success', 'successful', 'refunded'], true);

            if (!$success) {
                $payment->update([
                    'refund_status' => 'failed',
                    'refunded_amount' => $refundAmount,
                    'refund_response' => $response,
                ]);
                return ['success' => false, 'message' => 'Payment gateway did not confirm the refund.'];
            }

            $payment->update([
                'status' => 'refunded',
                'refund_status' => 'refunded',
                'refunded_amount' => $refundAmount,
                'refund_reference' => $response['refund_id']
                    ?? $response['order_id']
                    ?? $payment->transaction_id,
                'refund_response' => $response,
                'refunded_at' => now(),
            ]);

            return ['success' => true, 'message' => 'Refund completed successfully.'];
        } catch (\Throwable $exception) {
            Log::error('Gateway refund failed', [
                'payment_id' => $payment->id,
                'booking_id' => $payment->booking_id,
                'error' => $exception->getMessage(),
            ]);
            $payment->update([
                'refund_status' => 'failed',
                'refunded_amount' => $refundAmount,
            ]);
            return ['success' => false, 'message' => 'Refund could not be submitted to the payment gateway.'];
        }
    }

    public function export(Request $request)
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $agencyId = $request->string('agency')->trim()->toString();
        $date = $request->date('date');

        $bookings = Booking::with(['user', 'agency', 'package'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('booking_reference', 'like', "%{$search}%")
                        ->orWhere('package_name', 'like', "%{$search}%");
                })->orWhereHas('user', function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status && $status !== 'all', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($agencyId && $agencyId !== 'all', function ($query) use ($agencyId) {
                $query->where('agency_id', $agencyId);
            })
            ->when($date, function ($query) use ($date) {
                $query->whereDate('travel_date', $date);
            })
            ->orderByDesc('created_at')
            ->get();

        $lines = [
            ['Booking ID', 'Customer', 'Email', 'Package', 'Agency', 'Travel Date', 'Amount', 'Status'],
        ];

        foreach ($bookings as $booking) {
            $lines[] = [
                $booking->booking_reference,
                $booking->user?->name,
                $booking->user?->email,
                $booking->package_name,
                $booking->agency?->name,
                optional($booking->travel_date)->format('Y-m-d'),
                $booking->amount,
                $booking->status,
            ];
        }

        $output = collect($lines)->map(function ($row) {
            return collect($row)->map(function ($value) {
                $escaped = str_replace('"', '""', (string) $value);
                return '"' . $escaped . '"';
            })->implode(',');
        })->implode("\n");

        return response($output)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="bookings.csv"');
    }

    public function show(Booking $booking)
    {
        $booking->load(['user', 'agency', 'package', 'payments', 'modifications']);

        return view('admin.bookings.show', compact('booking'));
    }
}
