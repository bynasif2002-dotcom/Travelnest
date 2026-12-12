<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;

class SuperAdminDashboardController extends Controller
{
    public function index()
    {
        $paidPayments = Payment::query()
            ->where('status', 'paid')
            ->where('currency', config('app.currency', 'BDT'));

        return view('super-admin.dashboard', [
            'customerCount' => User::query()->whereIn('role', ['customer', 'user'])->count(),
            'agencyCount' => Agency::query()->count(),
            'pendingAgencyCount' => Agency::query()->where('status', 'pending')->count(),
            'activePackageCount' => Package::query()->where('status', 'active')->count(),
            'bookingCount' => Booking::query()->count(),
            'pendingBookingCount' => Booking::query()->where('status', 'pending')->count(),
            'completedBookingCount' => Booking::query()->where('status', 'completed')->count(),
            'paymentCount' => (clone $paidPayments)->count(),
            'revenue' => (float) (clone $paidPayments)->sum('amount'),
            'recentBookings' => Booking::query()
                ->with(['user', 'agency', 'payments'])
                ->orderByDesc('created_at')
                ->take(6)
                ->get(),
            'pendingAgencies' => Agency::query()
                ->where('status', 'pending')
                ->withCount('packages')
                ->orderByDesc('created_at')
                ->take(5)
                ->get(),
        ]);
    }
}
