<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Hotel;
use App\Models\Package;
use App\Models\Transport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_inventory_rejects_invalid_values_and_manages_hotel_and_transport(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));

        $agency = Agency::query()->create([
            'name' => 'Inventory Agency',
            'contact_person' => 'Inventory Owner',
            'email' => 'inventory@example.test',
            'phone' => '0123456789',
            'status' => 'approved',
        ]);
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Inventory Beach Package',
            'category' => 'beach',
            'price' => 100,
            'duration' => '3 Days',
            'location' => 'Inventory Bay',
            'capacity' => 10,
            'status' => 'active',
        ]);

        $this->get(route('admin.packages', ['category' => 'beach']))
            ->assertOk()
            ->assertSee('Inventory Beach Package');

        $this->from(route('admin.packages'))
            ->get(route('admin.packages', ['category' => 'invalid']))
            ->assertRedirect(route('admin.packages'))
            ->assertSessionHasErrors('category');

        $this->from(route('admin.packages'))
            ->post(route('admin.packages.store'), [
                'agency_id' => $agency->id,
                'name' => 'Invalid Category Package',
                'category' => 'invalid',
                'price' => 100,
                'duration' => '3 Days',
                'location' => 'Invalid Bay',
                'capacity' => 10,
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.packages'))
            ->assertSessionHasErrors('category');

        $package->update(['booked' => 5]);
        $this->from(route('admin.packages'))
            ->put(route('admin.packages.update', $package), [
                'agency_id' => $agency->id,
                'name' => $package->name,
                'category' => $package->category,
                'price' => $package->price,
                'duration' => $package->duration,
                'location' => $package->location,
                'capacity' => 4,
                'status' => $package->status,
            ])
            ->assertRedirect(route('admin.packages'))
            ->assertSessionHasErrors('capacity');

        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'capacity' => 10,
        ]);

        $this->post(route('admin.hotels.store'), [
            'name' => 'Inventory Hotel',
            'city' => 'Inventory City',
            'country' => 'Inventory Country',
            'price_per_night' => 120,
            'rating' => 4.5,
            'status' => 'active',
        ])->assertRedirect(route('admin.hotels.index'));

        $hotel = Hotel::query()->where('name', 'Inventory Hotel')->firstOrFail();
        $this->put(route('admin.hotels.update', $hotel), [
            'name' => 'Inventory Hotel Updated',
            'city' => 'Inventory City',
            'country' => 'Inventory Country',
            'price_per_night' => 130,
            'rating' => 4.7,
            'status' => 'inactive',
        ])->assertRedirect(route('admin.hotels.index'));

        $hotel->refresh();
        $this->assertSame('Inventory Hotel Updated', $hotel->name);
        $this->assertSame('inactive', $hotel->status);

        $this->get(route('admin.hotels.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Inventory Hotel Updated');

        $this->from(route('admin.hotels.index'))
            ->get(route('admin.hotels.index', ['status' => 'invalid']))
            ->assertRedirect(route('admin.hotels.index'))
            ->assertSessionHasErrors('status');

        $this->post(route('admin.transport.store'), [
            'name' => 'Inventory Bus',
            'type' => 'Bus',
            'provider' => 'Inventory Provider',
            'price_per_trip' => 50,
            'capacity' => 20,
            'status' => 'active',
        ])->assertRedirect(route('admin.transport.index'));

        $transport = Transport::query()->where('name', 'Inventory Bus')->firstOrFail();
        $this->put(route('admin.transport.update', $transport), [
            'name' => 'Inventory Bus Updated',
            'type' => 'Bus',
            'provider' => 'Inventory Provider',
            'price_per_trip' => 55,
            'capacity' => 25,
            'status' => 'inactive',
        ])->assertRedirect(route('admin.transport.index'));

        $transport->refresh();
        $this->assertSame('Inventory Bus Updated', $transport->name);
        $this->assertSame('inactive', $transport->status);

        $this->get(route('admin.transport.index', [
            'type' => 'Bus',
            'status' => 'inactive',
        ]))->assertOk()
            ->assertSee('Inventory Bus Updated');

        $this->from(route('admin.transport.index'))
            ->get(route('admin.transport.index', ['type' => 'invalid']))
            ->assertRedirect(route('admin.transport.index'))
            ->assertSessionHasErrors('type');

        $this->delete(route('admin.hotels.destroy', $hotel))
            ->assertRedirect(route('admin.hotels.index'));
        $this->delete(route('admin.transport.destroy', $transport))
            ->assertRedirect(route('admin.transport.index'));

        $this->assertDatabaseMissing('hotels', ['id' => $hotel->id]);
        $this->assertDatabaseMissing('transports', ['id' => $transport->id]);
    }
}
