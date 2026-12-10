<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgencyPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_agency_has_a_separate_login_page(): void
    {
        $this->get(route('agency.login'))
            ->assertOk()
            ->assertSee('Agency login');
    }

    public function test_agency_dashboard_only_shows_its_own_bookings(): void
    {
        $agency = $this->createAgency('Coastal Journeys');
        $otherAgency = $this->createAgency('Mountain Routes');
        $customer = User::factory()->create();

        Booking::factory()->for($customer)->create([
            'agency_id' => $agency->id,
            'booking_reference' => 'AGENCY-BOOKING-1',
            'status' => 'confirmed',
        ]);
        Booking::factory()->for($customer)->create([
            'agency_id' => $otherAgency->id,
            'booking_reference' => 'PRIVATE-OTHER-BOOKING',
            'status' => 'confirmed',
        ]);

        $this->actingAs($agency, 'agency')
            ->get(route('agency.dashboard'))
            ->assertOk()
            ->assertSee('Your agency performance')
            ->assertSee('AGENCY-BOOKING-1')
            ->assertDontSee('PRIVATE-OTHER-BOOKING');
    }

    private function createAgency(string $name): Agency
    {
        return Agency::query()->create([
            'name' => $name,
            'contact_person' => 'Agency Contact',
            'email' => str_replace(' ', '.', strtolower($name)) . '@example.test',
            'phone' => '0123456789',
            'password' => 'AgencyPassword123!',
            'status' => 'approved',
        ]);
    }
}
