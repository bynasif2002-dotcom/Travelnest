<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Booking;
use App\Models\Package;
use App\Models\PackageAvailability;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_pending_agency_cannot_sign_in_to_the_agency_portal(): void
    {
        $agency = Agency::query()->create([
            'name' => 'Pending Agency',
            'contact_person' => 'Pending Contact',
            'email' => 'pending-agency@example.test',
            'phone' => '0123456789',
            'password' => 'PendingAgencyPassword123!',
            'status' => 'pending',
        ]);

        $this->post(route('agency.login.submit'), [
            'email' => $agency->email,
            'password' => 'PendingAgencyPassword123!',
        ])
            ->assertSessionHasErrors('login', null, 'agency_login');

        $this->assertGuest('agency');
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

    public function test_agency_can_confirm_and_complete_its_own_booking(): void
    {
        $agency = $this->createAgency('Coastal Journeys');
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'agency_id' => $agency->id,
            'status' => 'pending',
        ]);

        $this->actingAs($agency, 'agency')
            ->put(route('agency.bookings.status', $booking), ['status' => 'confirmed'])
            ->assertRedirect(route('agency.dashboard'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);

        $this->put(route('agency.bookings.status', $booking), ['status' => 'completed'])
            ->assertRedirect(route('agency.dashboard'));
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'completed']);
    }

    public function test_agency_cannot_change_another_agency_booking(): void
    {
        $agency = $this->createAgency('Coastal Journeys');
        $otherAgency = $this->createAgency('Mountain Routes');
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'agency_id' => $otherAgency->id,
            'status' => 'pending',
        ]);

        $this->actingAs($agency, 'agency')
            ->put(route('agency.bookings.status', $booking), ['status' => 'confirmed'])
            ->assertForbidden();

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'pending']);
    }

    public function test_agency_cannot_skip_invalid_booking_status_transition(): void
    {
        $agency = $this->createAgency('Coastal Journeys');
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'agency_id' => $agency->id,
            'status' => 'pending',
        ]);

        $this->actingAs($agency, 'agency')
            ->from(route('agency.dashboard'))
            ->put(route('agency.bookings.status', $booking), ['status' => 'completed'])
            ->assertRedirect(route('agency.dashboard'))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'pending']);
    }

    public function test_agency_can_view_paid_earnings_and_package_totals(): void
    {
        $agency = $this->createAgency('Coastal Journeys');
        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'agency_id' => $agency->id,
            'package_name' => 'Coxs Bazar Escape',
            'status' => 'confirmed',
        ]);
        Payment::query()->create([
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'amount' => 5000,
            'currency' => 'BDT',
            'payment_method' => 'card',
            'transaction_id' => 'EARNINGS-TXN-1',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($agency, 'agency')
            ->get(route('agency.earnings'))
            ->assertOk()
            ->assertSee('Gross paid earnings')
            ->assertSee('5,000.00')
            ->assertSee('Coxs Bazar Escape');
    }

    public function test_agency_can_block_a_package_travel_date(): void
    {
        $agency = $this->createAgency('Calendar Agency');
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Calendar Tour',
            'category' => 'Tour',
            'price' => 3000,
            'duration' => '2 days',
            'location' => 'Sylhet',
            'capacity' => 10,
            'booked' => 0,
            'status' => 'active',
        ]);
        $blockedDate = now()->addDays(15)->format('Y-m-d');

        $this->actingAs($agency, 'agency')
            ->post(route('agency.availability.store'), [
                'package_id' => $package->id,
                'date' => $blockedDate,
                'capacity' => 10,
                'is_blocked' => 1,
            ])
            ->assertRedirect(route('agency.availability', ['package' => $package->id]));

        $availability = PackageAvailability::query()
            ->where('package_id', $package->id)
            ->firstOrFail();
        $this->assertSame($blockedDate, $availability->date->format('Y-m-d'));
        $this->assertTrue($availability->is_blocked);
    }

    public function test_agency_cannot_reduce_availability_below_reserved_count(): void
    {
        $agency = $this->createAgency('Capacity Agency');
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Capacity Tour',
            'category' => 'Tour',
            'price' => 3000,
            'duration' => '2 days',
            'location' => 'Sylhet',
            'capacity' => 10,
            'booked' => 0,
            'status' => 'active',
        ]);
        $travelDate = now()->addDays(15)->format('Y-m-d');
        PackageAvailability::query()->create([
            'package_id' => $package->id,
            'date' => $travelDate,
            'capacity' => 10,
            'booked' => 3,
            'is_blocked' => false,
        ]);

        $this->actingAs($agency, 'agency')
            ->from(route('agency.availability', ['package' => $package->id]))
            ->post(route('agency.availability.store'), [
                'package_id' => $package->id,
                'date' => $travelDate,
                'capacity' => 2,
                'is_blocked' => 0,
            ])
            ->assertRedirect(route('agency.availability', ['package' => $package->id]))
            ->assertSessionHasErrors('capacity');

        $availability = PackageAvailability::query()
            ->where('package_id', $package->id)
            ->whereDate('date', $travelDate)
            ->firstOrFail();
        $this->assertSame(10, $availability->capacity);
        $this->assertSame(3, $availability->booked);
    }

    public function test_agency_cannot_reduce_package_capacity_below_reserved_count(): void
    {
        $agency = $this->createAgency('Package Capacity Agency');
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Capacity Protected Tour',
            'category' => 'Tour',
            'price' => 3000,
            'duration' => '2 days',
            'location' => 'Sylhet',
            'capacity' => 10,
            'booked' => 4,
            'status' => 'active',
        ]);

        $this->actingAs($agency, 'agency')
            ->from(route('agency.packages.edit', $package->id))
            ->put(route('agency.packages.update', $package->id), [
                'name' => $package->name,
                'category' => $package->category,
                'price' => $package->price,
                'duration' => $package->duration,
                'location' => $package->location,
                'capacity' => 3,
                'status' => $package->status,
            ])
            ->assertRedirect(route('agency.packages.edit', $package->id))
            ->assertSessionHasErrors('capacity');

        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'capacity' => 10,
            'booked' => 4,
        ]);
    }

    public function test_agency_can_upload_and_replace_its_package_photo(): void
    {
        Storage::fake('public');
        $agency = $this->createAgency('Photo Agency');
        $imageContents = file_get_contents(base_path('public/images/dest_machu_picchu_1775112348652.png'));
        $packageData = [
            'name' => 'Photo Tour',
            'category' => 'Tour',
            'price' => 100,
            'duration' => '3 Days',
            'location' => 'Test Bay',
            'capacity' => 10,
            'status' => 'active',
        ];

        $this->actingAs($agency, 'agency')
            ->get(route('agency.packages.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false);

        $this->post(route('agency.packages.store'), $packageData + [
            'image' => UploadedFile::fake()->createWithContent('package.png', $imageContents),
        ])->assertRedirect(route('agency.packages.index'));

        $package = Package::query()->where('name', 'Photo Tour')->firstOrFail();
        $originalImage = $package->image_url;
        $this->assertNotEmpty($originalImage, 'Package image_url should not be empty');
        $this->assertTrue(Storage::disk('public')->exists($originalImage));

        /** @var \Illuminate\Filesystem\FilesystemAdapter $publicDisk */
        $publicDisk = Storage::disk('public');

        $this->get(route('agency.packages.edit', $package->id))
            ->assertOk()
            ->assertSee('Current Package Photo')
            ->assertSee($publicDisk->url($originalImage), false);

        $this->put(route('agency.packages.update', $package->id), $packageData + [
            'image' => UploadedFile::fake()->createWithContent('replacement.png', $imageContents),
        ])->assertRedirect(route('agency.packages.index'));

        $package->refresh();
        $this->assertNotSame($originalImage, $package->image_url);
        $this->assertFalse(Storage::disk('public')->exists($originalImage));
        $this->assertTrue(Storage::disk('public')->exists($package->image_url));
    }

    public function test_blocked_or_sold_out_date_rejects_booking(): void
    {
        $agency = $this->createAgency('Calendar Booking Agency');
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Date Limited Tour',
            'category' => 'Tour',
            'price' => 2500,
            'duration' => '1 day',
            'location' => 'Dhaka',
            'capacity' => 10,
            'booked' => 0,
            'status' => 'active',
        ]);
        $travelDate = now()->addDays(20)->format('Y-m-d');
        PackageAvailability::query()->create([
            'package_id' => $package->id,
            'date' => $travelDate,
            'capacity' => 1,
            'booked' => 1,
            'is_blocked' => false,
        ]);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->from(route('packages'))
            ->post(route('bookings.from-package'), [
                'package_id' => $package->id,
                'package_name' => $package->name,
                'amount' => $package->price,
                'travel_date' => $travelDate,
            ])
            ->assertRedirect(route('packages'))
            ->assertSessionHasErrors('travel_date');

        $this->assertDatabaseCount('bookings', 0);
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
