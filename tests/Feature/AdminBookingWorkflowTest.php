<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_confirm_and_complete_a_booking_in_order(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.bookings.status', $booking), ['status' => 'confirmed'])
            ->assertRedirect(route('admin.bookings'));
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);

        $this->put(route('admin.bookings.status', $booking), ['status' => 'completed'])
            ->assertRedirect(route('admin.bookings'));
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'completed']);
    }

    public function test_closed_bookings_cannot_be_reopened_or_cancelled_again(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'cancelled',
        ]);
        $this->actingAs($admin);

        $this->from(route('admin.bookings'))
            ->put(route('admin.bookings.status', $booking), ['status' => 'confirmed'])
            ->assertRedirect(route('admin.bookings'))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);

        $completedBooking = Booking::factory()->for($customer)->create([
            'status' => 'completed',
        ]);
        $this->from(route('admin.bookings'))
            ->put(route('admin.bookings.status', $completedBooking), ['status' => 'cancelled'])
            ->assertRedirect(route('admin.bookings'))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('bookings', ['id' => $completedBooking->id, 'status' => 'completed']);
    }

    public function test_cancelling_a_paid_booking_does_not_issue_an_automatic_refund(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'confirmed',
        ]);
        $payment = Payment::query()->create([
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'amount' => $booking->amount,
            'currency' => 'BDT',
            'payment_method' => 'card',
            'transaction_id' => 'TXN-' . $booking->id,
            'status' => 'success',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.bookings.status', $booking), ['status' => 'cancelled'])
            ->assertRedirect(route('admin.bookings'))
            ->assertSessionHas('success', 'Booking cancelled. No refund was issued automatically.');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'success']);
    }

    public function test_reports_show_completed_bookings_as_a_separate_metric(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $customer = User::factory()->create();
        Booking::factory()->for($customer)->create([
            'status' => 'completed',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Completed bookings');
    }

    public function test_customers_cannot_open_payment_checkout_for_closed_bookings(): void
    {
        $customer = User::factory()->create();

        foreach (['cancelled', 'completed'] as $status) {
            $booking = Booking::factory()->for($customer)->create([
                'status' => $status,
            ]);

            $this->actingAs($customer)
                ->get(route('payment.checkout', $booking))
                ->assertRedirect(route('user.bookings.index'))
                ->assertSessionHasErrors('payment');

            foreach (['payment.process', 'payment.initiate'] as $paymentRoute) {
                $this->from(route('payment.checkout', $booking))
                    ->post(route($paymentRoute), [
                        'booking_id' => $booking->id,
                        'payment_method' => 'demo',
                    ])
                    ->assertRedirect(route('user.bookings.index'))
                    ->assertSessionHasErrors('payment');
            }
        }

        $this->assertDatabaseCount('payments', 0);
    }
}
