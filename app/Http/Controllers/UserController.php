<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function dashboard()
    {
        return redirect()->route('user.bookings.index');
    }

    public function bookings(Request $request)
    {
        $bookings = Booking::query()
            ->where('user_id', $request->user()->id)
            ->with(['agency', 'payments', 'modifications'])
            ->latest()
            ->get();

        return view('user.bookings.index', compact('bookings'));
    }
}
