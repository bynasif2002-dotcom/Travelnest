<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Package;
use App\Models\PackageAvailability;
use App\Models\Payment;
use Illuminate\Http\Request;

class AgencyDashboardController extends Controller
{
    private const STATUS_TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['completed', 'cancelled'],
        'cancelled' => [],
        'completed' => [],
    ];

    public function index(Request $request)
    {
        $agency = $request->user('agency');
        $bookingCounts = $agency->bookings()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $packageCounts = $agency->packages()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $paidRevenue = Payment::query()
            ->where('currency', 'BDT')
            ->where('status', 'paid')
            ->whereHas('booking', function ($query) use ($agency) {
                $query->where('agency_id', $agency->id);
            })
            ->sum('amount');

        return view('agency.dashboard', [
            'agency' => $agency,
            'totalPackages' => $packageCounts->sum(),
            'activePackages' => $packageCounts->get('active', 0),
            'totalBookings' => $bookingCounts->sum(),
            'pendingBookings' => $bookingCounts->get('pending', 0),
            'confirmedBookings' => $bookingCounts->get('confirmed', 0),
            'completedBookings' => $bookingCounts->get('completed', 0),
            'upcomingTrips' => $agency->bookings()
                ->where('status', 'confirmed')
                ->whereDate('travel_date', '>=', today())
                ->count(),
            'paidRevenue' => $paidRevenue,
            'recentBookings' => $agency->bookings()
                ->with(['user', 'payments'])
                ->orderByDesc('created_at')
                ->take(6)
                ->get(),
        ]);
    }

    public function earnings(Request $request)
    {
        $agency = $request->user('agency');
        $start = $request->date('start');
        $end = $request->date('end');

        $paidPayments = Payment::query()
            ->with(['booking'])
            ->where('status', 'paid')
            ->whereHas('booking', function ($query) use ($agency) {
                $query->where('agency_id', $agency->id);
            })
            ->when($start, fn ($query) => $query->whereDate('paid_at', '>=', $start))
            ->when($end, fn ($query) => $query->whereDate('paid_at', '<=', $end))
            ->orderByDesc('paid_at')
            ->get();

        $grossEarnings = $paidPayments->sum('amount');

        $refundQuery = Booking::query()
            ->where('agency_id', $agency->id)
            ->where('refund_status', 'refunded');

        if ($start) {
            $refundQuery->whereDate('refunded_at', '>=', $start);
        }
        if ($end) {
            $refundQuery->whereDate('refunded_at', '<=', $end);
        }

        $refundAmount = (float) $refundQuery->sum('refund_amount');
        $packageTotals = $paidPayments
            ->groupBy(fn (Payment $payment) => $payment->booking?->package_name ?? 'Unknown package')
            ->map(fn ($payments) => (float) $payments->sum('amount'))
            ->sortDesc();

        return view('agency.earnings', [
            'agency' => $agency,
            'grossEarnings' => $grossEarnings,
            'refundAmount' => $refundAmount,
            'netEarnings' => max($grossEarnings - $refundAmount, 0),
            'paidPaymentCount' => $paidPayments->count(),
            'packageTotals' => $packageTotals,
            'payments' => $paidPayments->take(30),
            'start' => $start?->format('Y-m-d'),
            'end' => $end?->format('Y-m-d'),
        ]);
    }

    public function updateBookingStatus(Request $request, Booking $booking)
    {
        $agency = $request->user('agency');

        if ($booking->agency_id !== $agency->id) {
            abort(403, 'This booking belongs to another agency.');
        }

        $data = $request->validate([
            'status' => ['required', 'in:confirmed,cancelled,completed'],
        ]);

        if ($booking->status === $data['status']) {
            return redirect()->route('agency.dashboard')
                ->with('info', 'Booking status is unchanged.');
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
            : 'Booking status updated successfully.';

        return redirect()->route('agency.dashboard')->with('success', $message);
    }
}
