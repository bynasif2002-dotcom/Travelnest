<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPaymentReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_payments_and_export_every_matching_report_row(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));

        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create();

        for ($i = 1; $i <= 16; $i++) {
            Payment::query()->create([
                'user_id' => $customer->id,
                'booking_id' => $booking->id,
                'amount' => 100 + $i,
                'currency' => config('app.currency', 'BDT'),
                'payment_method' => 'card',
                'transaction_id' => 'EXPORT-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'status' => 'paid',
            ]);
        }

        $firstPayment = Payment::query()->where('transaction_id', 'EXPORT-001')->firstOrFail();

        $this->get(route('admin.payments', [
            'status' => 'paid',
            'search' => 'EXPORT-001',
        ]))->assertOk()
            ->assertSee('EXPORT-001')
            ->assertDontSee('EXPORT-016');

        $this->get(route('admin.payments.show', $firstPayment))
            ->assertOk()
            ->assertSee('EXPORT-001');

        $response = $this->get(route('admin.reports', [
            'range' => 'all',
            'export' => 'csv',
        ]))->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->getContent();
        for ($i = 1; $i <= 16; $i++) {
            $this->assertStringContainsString(
                'EXPORT-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                $csv
            );
        }
    }
}
