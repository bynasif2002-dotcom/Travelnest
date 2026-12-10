<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;

class AdminPaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();

        $payments = Payment::with(['user', 'booking', 'logs'])
            ->when($status, function ($query) use ($status) {
                if (in_array($status, ['success', 'paid'], true)) {
                    $query->whereIn('status', ['success', 'paid']);
                } else {
                    $query->where('status', $status);
                }
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('transaction_id', 'like', "%{$search}%")
                        ->orWhere('reference_no', 'like', "%{$search}%")
                        ->orWhereHas('booking', function ($bookingQuery) use ($search) {
                            $bookingQuery->where('booking_reference', 'like', "%{$search}%");
                        })
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $paymentStats = [
            'total' => Payment::count(),
            'successful' => Payment::whereIn('status', ['success', 'paid'])->count(),
            'pending' => Payment::where('status', 'pending')->count(),
            'failed' => Payment::where('status', 'failed')->count(),
            'revenue' => Payment::whereIn('status', ['success', 'paid'])->sum('amount'),
        ];

        return view('admin.payments', compact('payments', 'paymentStats', 'search'));
    }

    public function show(Payment $payment)
    {
        $payment->load(['booking.package.agency', 'booking.user', 'user', 'logs']);

        return view('admin.payments.show', compact('payment'));
    }
}
