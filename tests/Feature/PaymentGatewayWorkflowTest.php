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
            'status' => 'VALID',
            'amount' => 450,
            'currency' => 'BDT',
        ]);

        $this->actingAs($customer)
            ->post(route('payment.success'), [
                'tran_id' => $payment->transaction_id,
                'val_id' => 'test-validation-id',
            ])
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
            'status' => 'VALID',
            'amount' => 100,
            'currency' => 'BDT',
        ]);

        $this->post(route('payment.ipn'), [
            'tran_id' => $payment->transaction_id,
            'val_id' => 'test-validation-id',
        ])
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

    public function test_demo_sslcommerz_sandbox_payment_redirects_to_gateway(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'pending',
            'amount' => 450,
            'discount_amount' => 0,
        ]);

        config([
            'services.sslcommerz.store_id' => 'demo-store',
            'services.sslcommerz.store_password' => 'demo-password',
        ]);

        Http::fake([
            'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/gwprocess/v4/payment',
            ]),
        ]);

        $this->actingAs($customer)
            ->post(route('payment.initiate'), [
                'booking_id' => $booking->id,
                'payment_method' => 'card',
            ])
            ->assertRedirect('https://sandbox.sslcommerz.com/gwprocess/v4/payment');

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
                && $request['store_id'] === 'demo-store'
                && $request['store_passwd'] === 'demo-password'
                && $request['currency'] === 'BDT'
                && (float) $request['total_amount'] === 450.0;
        });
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
            'services.sslcommerz.store_id' => 'test-store',
            'services.sslcommerz.store_password' => 'test-password',
        ]);

        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
                => Http::response($verification),
        ]);
    }
}
