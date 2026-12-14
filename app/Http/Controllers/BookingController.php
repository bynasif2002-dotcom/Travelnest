<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Package;
use App\Models\PackageAvailability;
use App\Services\BookingPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function storeFromPackage(Request $request)
    {
        $data = $request->validate([
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'package_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'travel_date' => ['nullable', 'date', 'after_or_equal:today'],  // Travel date must be today or in future
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:20'],
            'child_count' => ['nullable', 'integer', 'min:0', 'lte:guest_count'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);

        $booking = DB::transaction(function () use ($request, $data) {
            $package = null;
            if (!empty($data['package_id'])) {
                $package = Package::with('agency')->lockForUpdate()->find($data['package_id']);
            }

            if ($package && $package->agency && $package->agency->status !== 'approved') {
                throw ValidationException::withMessages([
                    'booking' => 'This agency is not currently accepting bookings. Please contact support.',
                ]);
            }

            if ($package && $package->status === 'sold-out') {
                throw ValidationException::withMessages([
                    'booking' => 'This package is sold out.',
                ]);
            }

            if ($package && $package->status !== 'active') {
                throw ValidationException::withMessages([
                    'booking' => 'This package is not currently available for booking.',
                ]);
            }

            if ($package && $package->capacity > 0 && $package->booked >= $package->capacity) {
                throw ValidationException::withMessages([
                    'booking' => 'This package is sold out.',
                ]);
            }

            if ($package && !empty($data['travel_date'])) {
                $availability = PackageAvailability::query()
                    ->where('package_id', $package->id)
                    ->whereDate('date', $data['travel_date'])
                    ->lockForUpdate()
                    ->first();

                if ($availability) {
                    if ($availability->is_blocked) {
                        throw ValidationException::withMessages([
                            'travel_date' => 'This travel date is unavailable.',
                        ]);
                    }
                    if ($availability->booked >= $availability->capacity) {
                        throw ValidationException::withMessages([
                            'travel_date' => 'This travel date is sold out.',
                        ]);
                    }
                }
            }

            $guestCount = (int) ($data['guest_count'] ?? 1);
            $childCount = (int) ($data['child_count'] ?? 0);
            $pricing = app(BookingPricingService::class)->calculate(
                (float) ($package?->price ?? $data['amount']),
                $guestCount,
                $childCount,
                !empty($data['travel_date']) ? now()->parse($data['travel_date']) : null
            );
            $couponData = $this->applyCoupon(
                $pricing['amount'],
                $data['coupon_code'] ?? null,
                $request->user()->id,
                $package?->id
            );
            if ($couponData['invalid']) {
                throw ValidationException::withMessages([
                    'coupon_code' => 'Invalid or expired coupon code.',
                ]);
            }

            $booking = Booking::create([
                'user_id' => $request->user()->id,
                'agency_id' => $package?->agency_id,
                'package_id' => $package?->id,
                'booking_reference' => $this->generateReference(),
                'package_name' => $package?->name ?? $data['package_name'],
                'travel_date' => $data['travel_date'] ?? null,
                'guest_count' => $guestCount,
                'child_count' => $childCount,
                'base_amount' => $pricing['base_amount'],
                'seasonal_adjustment' => $pricing['seasonal_adjustment'],
                'group_discount' => $pricing['group_discount'],
                'service_fee' => $pricing['service_fee'],
                'tax_amount' => $pricing['tax_amount'],
                'amount' => $pricing['amount'],
                'discount_amount' => $couponData['discount'],
                'coupon_code' => $couponData['code'],
                'currency' => config('app.currency', 'BDT'),
                'status' => 'pending',
            ]);

            if ($package && $package->capacity > 0) {
                $package->increment('booked');
            }

            if ($package && !empty($data['travel_date'])) {
                PackageAvailability::query()
                    ->where('package_id', $package->id)
                    ->whereDate('date', $data['travel_date'])
                    ->increment('booked');
            }

            app(\App\Services\AdminNotificationService::class)
                ->bookingCreated($booking->booking_reference, $booking->id);

            if ($couponData['coupon_id']) {
                Coupon::whereKey($couponData['coupon_id'])->increment('used_count');
            }

            return $booking;
        });

        return redirect()->route('payment.checkout', $booking);
    }

    public function updateCoupon(Request $request, Booking $booking)
    {
        $this->authorizeBooking($booking);

        $data = $request->validate([
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);

        $code = $data['coupon_code'] ?? null;
        $couponData = $this->applyCoupon(
            $booking->amount,
            $code,
            $booking->user_id,
            $booking->package_id
        );
        if ($couponData['invalid']) {
            return back()->withErrors(['coupon_code' => 'Invalid or expired coupon code.'])->withInput();
        }

        $booking->update([
            'discount_amount' => $couponData['discount'],
            'coupon_code' => $couponData['code'],
        ]);

        if ($booking->getOriginal('coupon_code') && $booking->getOriginal('coupon_code') !== $couponData['code']) {
            Coupon::where('code', $booking->getOriginal('coupon_code'))->where('used_count', '>', 0)->decrement('used_count');
        }
        if ($couponData['coupon_id']) {
            Coupon::whereKey($couponData['coupon_id'])->increment('used_count');
        }

        $message = $couponData['code'] ? 'Coupon applied successfully.' : 'Coupon removed successfully.';
        return back()->with('coupon_success', $message);
    }

    public function updateTravellers(Request $request, Booking $booking)
    {
        $this->authorizeBooking($booking);

        $data = $request->validate([
            'travellers' => ['required', 'array', 'min:1', 'max:20'],
            'travellers.*.full_name' => ['required', 'string', 'max:255'],
            'travellers.*.age' => ['required', 'integer', 'min:1', 'max:120'],
            'travellers.*.gender' => ['required', 'in:male,female,other'],
            'travellers.*.phone' => ['nullable', 'string', 'max:30'],
            'travellers.*.passport_no' => ['nullable', 'string', 'max:100'],
            'travellers.*.special_requirements' => ['nullable', 'string', 'max:500'],
        ]);

        $travellers = collect($data['travellers'])->map(function (array $traveller) {
            return [
                'full_name' => trim($traveller['full_name']),
                'age' => (int) $traveller['age'],
                'gender' => $traveller['gender'],
                'phone' => isset($traveller['phone']) ? trim($traveller['phone']) : null,
                'passport_no' => isset($traveller['passport_no']) ? trim($traveller['passport_no']) : null,
                'special_requirements' => isset($traveller['special_requirements'])
                    ? trim($traveller['special_requirements'])
                    : null,
            ];
        })->values()->all();

        $booking->update(['travellers' => $travellers]);

        return back()->with('travellers_success', 'Traveller details saved successfully.');
    }

    public function updateTravelDate(Request $request, Booking $booking)
    {
        $this->authorizeBooking($booking);

        if (!in_array($booking->status, ['pending', 'confirmed'], true)) {
            return back()->withErrors([
                'travel_date' => 'The travel date cannot be changed for a closed booking.',
            ]);
        }

        $data = $request->validate([
            'travel_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        DB::transaction(function () use ($booking, $data) {
            $beforeDate = $booking->travel_date?->format('Y-m-d');
            if ($booking->package_id) {
                $newAvailability = PackageAvailability::query()
                    ->where('package_id', $booking->package_id)
                    ->whereDate('date', $data['travel_date'])
                    ->lockForUpdate()
                    ->first();

                if ($newAvailability && ($newAvailability->is_blocked
                    || $newAvailability->booked >= $newAvailability->capacity)) {
                    throw ValidationException::withMessages([
                        'travel_date' => 'This travel date is unavailable or sold out.',
                    ]);
                }

                if ($booking->travel_date) {
                    PackageAvailability::query()
                        ->where('package_id', $booking->package_id)
                        ->whereDate('date', $booking->travel_date->format('Y-m-d'))
                        ->where('booked', '>', 0)
                        ->decrement('booked');
                }

                if ($newAvailability) {
                    $newAvailability->increment('booked');
                }
            }

            $booking->update(['travel_date' => $data['travel_date']]);
            app(\App\Services\BookingModificationService::class)->record(
                $booking,
                'travel_date_changed',
                ['travel_date' => $beforeDate],
                ['travel_date' => $data['travel_date']]
            );
        });

        return back()->with('travel_date_success', 'Travel date updated successfully.');
    }

    public function cancel(Request $request, Booking $booking)
    {
        $this->authorizeBooking($booking);

        if (!in_array($booking->status, ['pending', 'confirmed'], true)) {
            return back()->withErrors([
                'cancellation' => 'This booking can no longer be cancelled.',
            ]);
        }

        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $paidPayment = $booking->payments()
            ->whereIn('status', ['paid', 'success'])
            ->latest()
            ->first();
        $oldStatus = $booking->status;

        $booking->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => trim($data['cancellation_reason']),
            'refund_status' => $paidPayment ? 'requested' : null,
            'refund_amount' => $paidPayment
                ? max($booking->amount - $booking->discount_amount, 0)
                : null,
            'refunded_at' => null,
        ]);
        app(\App\Services\BookingModificationService::class)->record(
            $booking,
            'cancelled',
            ['status' => $oldStatus],
            ['status' => 'cancelled'],
            trim($data['cancellation_reason'])
        );

        if ($booking->package_id) {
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

        app(\App\Services\AdminNotificationService::class)->create(
            'booking',
            'Booking cancelled',
            "Booking {$booking->booking_reference} was cancelled by the customer.",
            route('admin.bookings.show', $booking->id),
            null,
            ['booking_id' => $booking->id]
        );

        $message = $paidPayment
            ? 'Booking cancelled. A refund request has been submitted for review.'
            : 'Booking cancelled successfully.';

        return redirect()->route('user.bookings.index')->with('success', $message);
    }

    private function generateReference(): string
    {
        do {
            $reference = 'BK-' . strtoupper(Str::random(6));
        } while (Booking::where('booking_reference', $reference)->exists());

        return $reference;
    }

    private function authorizeBooking(Booking $booking): void
    {
        $user = auth()->user();
        $isAdmin = $user && (($user->role ?? null) === 'admin' || ($user->is_admin ?? false));

        if (!$isAdmin && $booking->user_id !== auth()->id()) {
            abort(403);
        }
    }

    private function applyCoupon(float $amount, ?string $code, int $userId, ?int $packageId): array
    {
        if (!$code) {
            return ['discount' => 0, 'code' => null, 'coupon_id' => null, 'invalid' => false];
        }

        $coupon = Coupon::query()
            ->where('code', strtoupper($code))
            ->where('active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();

        if (!$coupon) {
            return ['discount' => 0, 'code' => null, 'coupon_id' => null, 'invalid' => true];
        }

        if ($amount < (float) $coupon->minimum_amount) {
            return ['discount' => 0, 'code' => null, 'coupon_id' => null, 'invalid' => true];
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return ['discount' => 0, 'code' => null, 'coupon_id' => null, 'invalid' => true];
        }

        if ($coupon->per_user_limit !== null) {
            $userUses = Booking::query()
                ->where('user_id', $userId)
                ->where('coupon_code', $coupon->code)
                ->where('status', '!=', 'cancelled')
                ->count();
            if ($userUses >= $coupon->per_user_limit) {
                return ['discount' => 0, 'code' => null, 'coupon_id' => null, 'invalid' => true];
            }
        }

        if (!empty($coupon->package_ids) && $packageId && !in_array($packageId, $coupon->package_ids, true)) {
            return ['discount' => 0, 'code' => null, 'coupon_id' => null, 'invalid' => true];
        }

        $discount = 0;
        if ($coupon->type === 'fixed') {
            $discount = min($amount, (float) $coupon->value);
        } else {
            $discount = ($amount * (float) $coupon->value) / 100;
        }

        return [
            'discount' => round($discount, 2),
            'code' => $coupon->code,
            'coupon_id' => $coupon->id,
            'invalid' => false,
        ];
    }
}
