<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_database_backed_metrics_and_trends(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 12)->setTime(12, 0));

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $customer = User::factory()->create(['role' => 'customer']);
        User::factory()->create(['role' => 'operations']);

        $agency = Agency::query()->create([
            'name' => 'Dashboard Agency',
            'contact_person' => 'Agency Contact',
            'email' => 'dashboard-agency@example.test',
            'phone' => '0123456789',
            'status' => 'approved',
        ]);
        Agency::query()->create([
            'name' => 'Pending Dashboard Agency',
            'contact_person' => 'Pending Contact',
            'email' => 'pending-dashboard-agency@example.test',
            'phone' => '0123456780',
            'status' => 'pending',
        ]);
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Dashboard Package',
            'category' => 'Beach',
            'price' => 500,
            'duration' => '3 days',
            'location' => 'Test Coast',
            'capacity' => 10,
            'status' => 'active',
        ]);

        $currentBooking = Booking::factory()->for($customer)->create([
            'package_id' => $package->id,
            'agency_id' => $agency->id,
            'status' => 'confirmed',
        ]);
        $currentBooking->forceFill(['created_at' => now(), 'updated_at' => now()])->save();
        $previousMonthBooking = Booking::factory()->for($customer)->create([
            'package_id' => $package->id,
            'agency_id' => $agency->id,
            'status' => 'pending',
        ]);
        $previousMonthBooking->forceFill([
            'created_at' => now()->subMonth(),
            'updated_at' => now()->subMonth(),
        ])->save();
        $uncategorizedBooking = Booking::factory()->for($customer)->create([
            'package_id' => null,
            'status' => 'cancelled',
        ]);
        $uncategorizedBooking->forceFill(['created_at' => now(), 'updated_at' => now()])->save();

        $this->createPayment($customer, $currentBooking, 1000, 'paid', 'DASHBOARD-CURRENT', 200, now());
        $this->createPayment($customer, $previousMonthBooking, 500, 'paid', 'DASHBOARD-PREVIOUS', 0, now()->subMonth());
        $this->createPayment($customer, $currentBooking, 300, 'refunded', 'DASHBOARD-REFUNDED', null, now());
        $this->createPayment($customer, $currentBooking, 900, 'failed', 'DASHBOARD-FAILED', 0, now());

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('revenueTotal', 1300.0)
            ->assertViewHas('activeBookings', 2)
            ->assertViewHas('registeredAgencies', 2)
            ->assertViewHas('totalUsers', 1)
            ->assertViewHas('userRoleCounts', function ($counts) {
                $this->assertSame(1, $counts->get('admin'));
                $this->assertSame(1, $counts->get('operations'));
                $this->assertSame(1, $counts->get('customer'));

                return true;
            })
            ->assertViewHas('revenueTrend', function ($trend) {
                $this->assertCount(7, $trend);
                $this->assertSame(500.0, $trend[5]);
                $this->assertSame(800.0, $trend[6]);

                return true;
            })
            ->assertViewHas('bookingCategoryLabels', ['Beach', 'Other'])
            ->assertViewHas('bookingCategoryCounts', [2, 1])
            ->assertViewHas('weeklyBookingTrend', function ($trend) {
                $this->assertCount(7, $trend);
                $this->assertSame(2, $trend[6]);

                return true;
            })
            ->assertSee('BDT 1,300.00')
            ->assertSee('User module')
            ->assertSee('Add User')
            ->assertDontSee('$124,563');
    }

    public function test_dashboard_shows_zero_counts_when_there_are_no_records(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('revenueTotal', 0.0)
            ->assertViewHas('activeBookings', 0)
            ->assertViewHas('registeredAgencies', 0)
            ->assertViewHas('totalUsers', 0)
            ->assertViewHas('bookingCategoryLabels', [])
            ->assertViewHas('bookingCategoryCounts', [])
            ->assertViewHas('weeklyBookingTrend', [0, 0, 0, 0, 0, 0, 0]);
    }

    private function createPayment(
        User $customer,
        Booking $booking,
        float $amount,
        string $status,
        string $transactionId,
        ?float $refundedAmount,
        \DateTimeInterface $createdAt
    ): Payment {
        $payment = Payment::query()->create([
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'amount' => $amount,
            'currency' => 'BDT',
            'payment_method' => 'card',
            'transaction_id' => $transactionId,
            'status' => $status,
            'refunded_amount' => $refundedAmount,
        ]);

        $payment->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        return $payment;
    }
}
