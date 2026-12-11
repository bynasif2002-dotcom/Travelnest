<?php

namespace App\Services;

use App\Models\AdminNotification;
use Illuminate\Support\Facades\Log;

class AdminNotificationService
{
    public function create(
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?int $userId = null,
        array $data = []
    ): void {
        try {
            AdminNotification::query()->create([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
                'is_read' => false,
                'data' => $data,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Failed to create admin notification', [
                'type' => $type,
                'title' => $title,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function bookingCreated(string $reference, int $bookingId): void
    {
        $this->create(
            'booking',
            'New booking received',
            "Booking {$reference} is waiting for processing.",
            route('admin.bookings.show', $bookingId),
            null,
            ['booking_id' => $bookingId]
        );
    }

    public function paymentPaid(string $reference, int $paymentId, float $amount): void
    {
        $this->create(
            'payment',
            'Payment confirmed',
            "Payment for {$reference} was confirmed for " . number_format($amount, 2) . ' BDT.',
            route('admin.payments.show', $paymentId),
            null,
            ['payment_id' => $paymentId]
        );
    }

    public function refundUpdated(string $reference, string $status, float $amount): void
    {
        $this->create(
            'payment',
            'Refund request updated',
            "Refund for {$reference} is " . strtolower($status) . ' (' . number_format($amount, 2) . ' BDT).',
            null,
            null,
            ['booking_reference' => $reference]
        );
    }

    public function agencyRegistered(string $name, int $agencyId): void
    {
        $this->create(
            'agency',
            'New agency registration',
            "{$name} is awaiting approval.",
            route('admin.agencies'),
            null,
            ['agency_id' => $agencyId]
        );
    }

    public function agencyApproved(string $name): void
    {
        $this->create(
            'agency',
            'Agency approved',
            "{$name} was approved and can manage its packages.",
            route('admin.agencies'),
            null
        );
    }

    public function agencyRejected(string $name): void
    {
        $this->create(
            'agency',
            'Agency rejected',
            "{$name} registration was rejected.",
            route('admin.agencies'),
            null
        );
    }
}
