<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingModification;

class BookingModificationService
{
    public function record(
        Booking $booking,
        string $action,
        array $before,
        array $after,
        ?string $reason = null
    ): void {
        $actorType = 'system';
        $actorId = null;

        if (auth('agency')->check()) {
            $actorType = 'agency';
            $actorId = auth('agency')->id();
        } elseif (auth()->check()) {
            $actorType = 'customer';
            $actorId = auth()->id();
            if (auth()->user()->isAdminPanelUser()) {
                $actorType = 'admin';
            }
        }

        BookingModification::query()->create([
            'booking_id' => $booking->id,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'reason' => $reason,
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
