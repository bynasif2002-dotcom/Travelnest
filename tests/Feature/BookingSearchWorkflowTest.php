<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Booking;
use App\Models\Package;
use App\Models\PackageAvailability;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSearchWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_package_search_filters_by_destination_date_guests_and_price_tier(): void
    {
        $agency = $this->createAgency();
        $budgetPackage = $this->createPackage($agency, 'Beach Budget Tour', 400, 10);
        $this->createPackage($agency, 'Beach Mid Tour', 800, 10);
        $this->createPackage($agency, 'Beach Premium Tour', 2000, 10);
        $this->createPackage($agency, 'Beach Small Tour', 300, 2);
        $blockedPackage = $this->createPackage($agency, 'Beach Blocked Tour', 300, 10);

        $dateFrom = now()->addDays(10)->format('Y-m-d');
        $dateTo = now()->addDays(12)->format('Y-m-d');
        PackageAvailability::query()->create([
            'package_id' => $blockedPackage->id,
            'date' => now()->addDays(11)->format('Y-m-d'),
            'capacity' => 10,
            'booked' => 0,
            'is_blocked' => true,
        ]);

        $this->get(route('packages', [
            'destination' => 'Beach',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'guests' => 3,
            'price_tier' => 'budget',
        ]))
            ->assertOk()
            ->assertSee($budgetPackage->name)
            ->assertDontSee('Beach Mid Tour')
            ->assertDontSee('Beach Premium Tour')
            ->assertDontSee('Beach Small Tour')
            ->assertDontSee($blockedPackage->name);
    }

    public function test_booking_calculates_guest_child_group_tax_and_service_fee(): void
    {
        config([
            'travelnest.pricing.service_fee_percent' => 5,
            'travelnest.pricing.tax_percent' => 15,
            'travelnest.pricing.group_discount_percent' => 10,
            'travelnest.pricing.group_min_guests' => 5,
            'travelnest.pricing.child_price_percent' => 50,
            'travelnest.pricing.seasonal_start_month' => 12,
            'travelnest.pricing.seasonal_end_month' => 2,
            'travelnest.pricing.seasonal_multiplier' => 1.20,
        ]);

        $agency = $this->createAgency();
        $package = $this->createPackage($agency, 'Dynamic Price Tour', 100, 10);
        $customer = User::factory()->create();
        $travelDate = now()->addMonths(6)->format('Y-m-d');

        $this->actingAs($customer)
            ->post(route('bookings.from-package'), [
                'package_id' => $package->id,
                'package_name' => $package->name,
                'amount' => $package->price,
                'travel_date' => $travelDate,
                'guest_count' => 5,
                'child_count' => 1,
            ])
            ->assertRedirect();

        $booking = Booking::query()->where('package_id', $package->id)->firstOrFail();
        $this->assertSame(5, $booking->guest_count);
        $this->assertSame(1, $booking->child_count);
        $this->assertSame('450.00', $booking->base_amount);
        $this->assertSame('0.00', $booking->seasonal_adjustment);
        $this->assertSame('45.00', $booking->group_discount);
        $this->assertSame('20.25', $booking->service_fee);
        $this->assertSame('60.75', $booking->tax_amount);
        $this->assertSame('486.00', $booking->amount);
    }

    public function test_booking_applies_seasonal_price_multiplier(): void
    {
        config([
            'travelnest.pricing.service_fee_percent' => 5,
            'travelnest.pricing.tax_percent' => 15,
            'travelnest.pricing.group_discount_percent' => 10,
            'travelnest.pricing.group_min_guests' => 5,
            'travelnest.pricing.child_price_percent' => 50,
            'travelnest.pricing.seasonal_start_month' => 12,
            'travelnest.pricing.seasonal_end_month' => 2,
            'travelnest.pricing.seasonal_multiplier' => 1.20,
        ]);

        $agency = $this->createAgency();
        $package = $this->createPackage($agency, 'Seasonal Tour', 100, 10);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('bookings.from-package'), [
                'package_id' => $package->id,
                'package_name' => $package->name,
                'amount' => $package->price,
                'travel_date' => now()->addMonth()->format('Y-m-d'),
                'guest_count' => 1,
                'child_count' => 0,
            ])
            ->assertRedirect();

        $booking = Booking::query()->where('package_id', $package->id)->firstOrFail();
        $this->assertSame('100.00', $booking->base_amount);
        $this->assertSame('20.00', $booking->seasonal_adjustment);
        $this->assertSame('6.00', $booking->service_fee);
        $this->assertSame('18.00', $booking->tax_amount);
        $this->assertSame('144.00', $booking->amount);
    }

    private function createAgency(): Agency
    {
        return Agency::query()->create([
            'name' => 'Booking Search Agency',
            'contact_person' => 'Search Agent',
            'email' => 'booking-search@example.test',
            'phone' => '0123456789',
            'password' => 'password',
            'status' => 'approved',
        ]);
    }

    private function createPackage(Agency $agency, string $name, float $price, int $capacity): Package
    {
        return Package::query()->create([
            'agency_id' => $agency->id,
            'name' => $name,
            'category' => 'beach',
            'price' => $price,
            'duration' => '3 Days',
            'location' => 'Coxs Bazar',
            'capacity' => $capacity,
            'booked' => 0,
            'status' => 'active',
        ]);
    }
}
