<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;

class AgencyDashboardController extends Controller
{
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
            ->whereIn('status', ['paid', 'success'])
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
}
