<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentConfirmationJob;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PaymentGatewayWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_gateway_callback_verifies_and_confirms_payment(): void
    {
        Queue::fake();
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'pending',
            'amount' => 450,
        ]);
        $payment = $this->createPendingPayment($customer, $booking);

        $this->fakeGatewayResponses([
            'sp_code' => '000',
            'transaction_status' => 'Success',
            'amount' => 450,
            'currency' => 'BDT',
        ]);

        $this->actingAs($customer)
            ->post(route('payment.success'), ['order_id' => $payment->transaction_id])
            ->assertRedirect(route('payment.checkout', $booking));

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'confirmed',
        ]);
        Queue::assertPushed(SendPaymentConfirmationJob::class);
    }

    public function test_ipn_rejects_mismatched_payment_amount(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'pending',
            'amount' => 450,
        ]);
        $payment = $this->createPendingPayment($customer, $booking);

        $this->fakeGatewayResponses([
            'sp_code' => '000',
            'transaction_status' => 'Success',
            'amount' => 100,
            'currency' => 'BDT',
        ]);

        $this->post(route('payment.ipn'), ['order_id' => $payment->transaction_id])
            ->assertStatus(400)
            ->assertContent('INVALID');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'failed',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'pending',
        ]);
    }

    public function test_real_payment_method_does_not_fallback_to_local_payment(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'pending',
            'amount' => 450,
        ]);

        Http::fake([
            '*' => Http::failedConnection('Gateway unavailable'),
        ]);

        $this->actingAs($customer)
            ->from(route('payment.checkout', $booking))
            ->post(route('payment.initiate'), [
                'booking_id' => $booking->id,
                'payment_method' => 'card',
            ])
            ->assertRedirect(route('payment.checkout', $booking))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'payment_method' => 'card',
            'status' => 'failed',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'pending',
        ]);
    }

    private function createPendingPayment(User $customer, Booking $booking): Payment
    {
        return Payment::query()->create([
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'amount' => 450,
            'currency' => 'BDT',
            'payment_method' => 'card',
            'transaction_id' => 'TN-' . $booking->id . '-TEST',
            'status' => 'pending',
        ]);
    }

    private function fakeGatewayResponses(array $verification): void
    {
        config([
            'services.shurjopay.sandbox' => true,
            'services.shurjopay.retry_times' => 2,
            'services.shurjopay.retry_delay_ms' => 1,
        ]);

        Http::fake([
            'https://sandbox.shurjopayment.com/api/get_token' => Http::response([
                'token' => 'gateway-token',
                'store_id' => 'store-1',
            ]),
            'https://sandbox.shurjopayment.com/api/verification' => Http::response($verification),
        ]);
    }
}
