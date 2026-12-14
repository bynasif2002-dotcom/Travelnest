<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\AdminNotification;
use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Package;
use App\Models\PackageReview;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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

    public function test_customer_can_cancel_paid_booking_and_create_refund_request(): void
    {
        $agency = Agency::query()->create([
            'name' => 'Cancellation Agency',
            'contact_person' => 'Agent',
            'email' => 'cancellation@example.test',
            'phone' => '0123456789',
            'password' => 'password',
            'status' => 'approved',
        ]);
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Refundable Tour',
            'category' => 'Tour',
            'price' => 3000,
            'duration' => '2 days',
            'location' => 'Coxs Bazar',
            'capacity' => 5,
            'booked' => 1,
            'status' => 'active',
        ]);
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'agency_id' => $agency->id,
            'package_id' => $package->id,
            'status' => 'confirmed',
            'amount' => 3000,
            'discount_amount' => 300,
        ]);
        Payment::query()->create([
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'amount' => 2700,
            'currency' => 'BDT',
            'payment_method' => 'card',
            'transaction_id' => 'CANCEL-TXN-1',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($customer)
            ->put(route('bookings.cancel', $booking), [
                'cancellation_reason' => 'My travel plans changed.',
            ])
            ->assertRedirect(route('user.bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'cancelled',
            'refund_status' => 'requested',
            'refund_amount' => 2700,
        ]);
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'booked' => 0]);
    }

    public function test_admin_refund_calls_gateway_and_marks_payment_refunded(): void
    {
        config([
            'services.shurjopay.refund_enabled' => true,
            'services.shurjopay.refund_url' => 'https://gateway.example.test/refund',
        ]);

        Http::fake([
            'https://sandbox.shurjopayment.com/api/get_token' => Http::response([
                'token' => 'test-token',
                'store_id' => 'test-store',
            ], 200),
            'https://gateway.example.test/refund' => Http::response([
                'sp_code' => '000',
                'refund_id' => 'REF-123',
                'status' => 'success',
            ], 200),
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'cancelled',
            'refund_status' => 'approved',
            'refund_amount' => 2500,
        ]);
        $payment = Payment::query()->create([
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'amount' => 2500,
            'currency' => 'BDT',
            'payment_method' => 'card',
            'transaction_id' => 'GATEWAY-REFUND-1',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.bookings.refund', $booking), [
                'refund_status' => 'refunded',
                'refund_amount' => 2500,
            ])
            ->assertRedirect(route('admin.bookings.show', $booking))
            ->assertSessionHas('success');

        $payment->refresh();
        $booking->refresh();
        $this->assertSame('refunded', $payment->status);
        $this->assertSame('refunded', $payment->refund_status);
        $this->assertSame('REF-123', $payment->refund_reference);
        $this->assertSame('refunded', $booking->refund_status);
        $this->assertNotNull($booking->refunded_at);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'refund');
        });
    }

    public function test_admin_can_update_cancelled_booking_refund_status(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'cancelled',
            'refund_status' => 'requested',
            'refund_amount' => 2500,
        ]);
        Payment::query()->create([
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'amount' => 2500,
            'currency' => 'BDT',
            'payment_method' => 'card',
            'transaction_id' => 'MANUAL-REFUND-1',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.bookings.refund', $booking), [
                'refund_status' => 'refunded',
                'refund_amount' => 2500,
            ])
            ->assertRedirect(route('admin.bookings.show', $booking));

        $booking->refresh();
        $this->assertSame('refunded', $booking->refund_status);
        $this->assertNotNull($booking->refunded_at);
    }

    public function test_customer_can_reschedule_pending_or_confirmed_booking(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'confirmed',
            'travel_date' => now()->addDays(10)->format('Y-m-d'),
        ]);
        $newDate = now()->addDays(30)->format('Y-m-d');

        $this->actingAs($customer)
            ->from(route('user.bookings.index'))
            ->put(route('bookings.travel-date', $booking), [
                'travel_date' => $newDate,
            ])
            ->assertRedirect(route('user.bookings.index'))
            ->assertSessionHas('travel_date_success');

        $booking->refresh();
        $this->assertSame($newDate, $booking->travel_date->format('Y-m-d'));
        $this->assertDatabaseHas('booking_modifications', [
            'booking_id' => $booking->id,
            'action' => 'travel_date_changed',
        ]);
    }

    public function test_customer_cannot_reschedule_closed_booking(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'cancelled',
        ]);

        $this->actingAs($customer)
            ->from(route('user.bookings.index'))
            ->put(route('bookings.travel-date', $booking), [
                'travel_date' => now()->addDays(30)->format('Y-m-d'),
            ])
            ->assertRedirect(route('user.bookings.index'))
            ->assertSessionHasErrors('travel_date');
    }

    public function test_notification_service_creates_and_can_mark_read(): void
    {
        app(\App\Services\AdminNotificationService::class)
            ->bookingCreated('BK-NOTIFY1', 123);

        $notification = AdminNotification::query()->firstOrFail();
        $this->assertSame('booking', $notification->type);
        $this->assertFalse($notification->is_read);

        $notification->update(['is_read' => true]);
        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_coupon_enforces_usage_limit_and_minimum_amount(): void
    {
        $agency = Agency::query()->create([
            'name' => 'Coupon Agency',
            'contact_person' => 'Agent',
            'email' => 'coupon@example.test',
            'phone' => '0123456789',
            'password' => 'password',
            'status' => 'approved',
        ]);
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Coupon Tour',
            'category' => 'Tour',
            'price' => 500,
            'duration' => '1 day',
            'location' => 'Dhaka',
            'capacity' => 10,
            'booked' => 0,
            'status' => 'active',
        ]);
        Coupon::query()->create([
            'code' => 'LIMITED',
            'type' => 'fixed',
            'value' => 100,
            'minimum_amount' => 1000,
            'usage_limit' => 1,
            'used_count' => 0,
            'per_user_limit' => 1,
            'package_ids' => [$package->id],
            'active' => true,
        ]);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->from(route('packages'))
            ->post(route('bookings.from-package'), [
                'package_id' => $package->id,
                'package_name' => $package->name,
                'amount' => $package->price,
                'travel_date' => now()->addDays(7)->format('Y-m-d'),
                'coupon_code' => 'LIMITED',
            ])
            ->assertRedirect(route('packages'))
            ->assertSessionHasErrors('coupon_code');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_paid_customer_can_submit_package_review_for_moderation(): void
    {
        $agency = Agency::query()->create([
            'name' => 'Review Agency',
            'contact_person' => 'Agent',
            'email' => 'review@example.test',
            'phone' => '0123456789',
            'password' => 'password',
            'status' => 'approved',
        ]);
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Reviewed Tour',
            'category' => 'Tour',
            'price' => 4000,
            'duration' => '2 days',
            'location' => 'Sylhet',
            'capacity' => 10,
            'booked' => 0,
            'status' => 'active',
        ]);
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'agency_id' => $agency->id,
            'package_id' => $package->id,
            'status' => 'confirmed',
        ]);
        Payment::query()->create([
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'amount' => 4000,
            'currency' => 'BDT',
            'payment_method' => 'card',
            'transaction_id' => 'REVIEW-TXN-1',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('packages.reviews.store', $package), [
                'rating' => 5,
                'title' => 'Excellent trip',
                'comment' => 'The package and guide were excellent.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('package_reviews', [
            'package_id' => $package->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'status' => 'pending',
            'verified_purchase' => true,
        ]);
    }

    public function test_unpaid_customer_cannot_submit_package_review(): void
    {
        $agency = Agency::query()->create([
            'name' => 'No Review Agency',
            'contact_person' => 'Agent',
            'email' => 'noreview@example.test',
            'phone' => '0123456789',
            'password' => 'password',
            'status' => 'approved',
        ]);
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Unpaid Tour',
            'category' => 'Tour',
            'price' => 2000,
            'duration' => '1 day',
            'location' => 'Dhaka',
            'capacity' => 10,
            'booked' => 0,
            'status' => 'active',
        ]);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->from(route('packages'))
            ->post(route('packages.reviews.store', $package), [
                'rating' => 4,
                'comment' => 'I have not actually paid for this package.',
            ])
            ->assertRedirect(route('packages'))
            ->assertSessionHasErrors('review');

        $this->assertDatabaseCount('package_reviews', 0);
    }

    public function test_package_capacity_is_reserved_and_sold_out_bookings_are_rejected(): void
    {
        $agency = Agency::query()->create([
            'name' => 'Capacity Agency',
            'contact_person' => 'Agent',
            'email' => 'capacity@example.test',
            'phone' => '0123456789',
            'password' => 'password',
            'status' => 'approved',
        ]);
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'One Seat Tour',
            'category' => 'Tour',
            'price' => 5000,
            'duration' => '1 day',
            'location' => 'Dhaka',
            'capacity' => 1,
            'booked' => 0,
            'status' => 'active',
        ]);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('bookings.from-package'), [
                'package_id' => $package->id,
                'package_name' => $package->name,
                'amount' => $package->price,
                'travel_date' => now()->addDays(7)->format('Y-m-d'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('packages', ['id' => $package->id, 'booked' => 1]);

        $secondCustomer = User::factory()->create();
        $this->actingAs($secondCustomer)
            ->from(route('packages'))
            ->post(route('bookings.from-package'), [
                'package_id' => $package->id,
                'package_name' => $package->name,
                'amount' => $package->price,
                'travel_date' => now()->addDays(7)->format('Y-m-d'),
            ])
            ->assertRedirect(route('packages'))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_sold_out_package_cannot_be_booked(): void
    {
        $agency = Agency::query()->create([
            'name' => 'Sold Out Agency',
            'contact_person' => 'Agent',
            'email' => 'sold-out@example.test',
            'phone' => '0123456789',
            'password' => 'password',
            'status' => 'approved',
        ]);
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Sold Out Tour',
            'category' => 'Tour',
            'price' => 5000,
            'duration' => '1 day',
            'location' => 'Dhaka',
            'capacity' => 10,
            'booked' => 0,
            'status' => 'sold-out',
        ]);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->from(route('packages'))
            ->post(route('bookings.from-package'), [
                'package_id' => $package->id,
                'package_name' => $package->name,
                'amount' => $package->price,
                'travel_date' => now()->addDays(7)->format('Y-m-d'),
            ])
            ->assertRedirect(route('packages'))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('bookings', 0);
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

    public function test_simple_payment_uses_paid_status_and_confirms_booking(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'pending',
        ]);

        $this->actingAs($customer)
            ->post(route('payment.process'), [
                'booking_id' => $booking->id,
                'payment_method' => 'demo',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'confirmed',
        ]);
    }

    public function test_customer_can_save_traveller_details_for_their_booking(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create();

        $this->actingAs($customer)
            ->from(route('payment.checkout', $booking))
            ->put(route('bookings.travellers', $booking), [
                'travellers' => [
                    [
                        'full_name' => 'Amina Rahman',
                        'age' => 29,
                        'gender' => 'female',
                        'phone' => '01700000000',
                        'passport_no' => 'AB123456',
                        'special_requirements' => 'Vegetarian meal',
                    ],
                ],
            ])
            ->assertRedirect(route('payment.checkout', $booking))
            ->assertSessionHas('travellers_success');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
        ]);

        $booking->refresh();
        $this->assertSame('Amina Rahman', $booking->travellers[0]['full_name']);
        $this->assertSame(29, $booking->travellers[0]['age']);
    }

    public function test_customer_cannot_save_traveller_details_for_another_customer(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $booking = Booking::factory()->for($owner)->create();

        $this->actingAs($otherCustomer)
            ->put(route('bookings.travellers', $booking), [
                'travellers' => [
                    [
                        'full_name' => 'Unauthorized User',
                        'age' => 30,
                        'gender' => 'other',
                    ],
                ],
            ])
            ->assertForbidden();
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
