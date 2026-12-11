<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Package;
use App\Models\PackageAvailability;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bookings:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire pending bookings older than 24 hours';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expiredBookings = Booking::query()
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subHours(24))
            ->get();

        foreach ($expiredBookings as $booking) {
            $booking->update(['status' => 'cancelled']);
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
        }

        $expiredCount = $expiredBookings->count();

        $this->info("Expired {$expiredCount} pending booking(s).");

        return self::SUCCESS;
    }
}
