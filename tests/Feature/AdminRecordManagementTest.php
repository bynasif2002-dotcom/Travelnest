<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Agency;
use App\Models\Experience;
use App\Models\Hotel;
use App\Models\Package;
use App\Models\PageHero;
use App\Models\Story;
use App\Models\Transport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminRecordManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_export_bookings_as_csv(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));

        $this->get(route('admin.bookings.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="bookings.csv"')
            ->assertSee('Booking ID');
    }

    public function test_admin_can_create_update_and_delete_coupon(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));

        $this->post(route('admin.coupons.store'), [
            'code' => ' spring25 ',
            'type' => 'percent',
            'value' => 25,
            'active' => true,
        ])->assertRedirect(route('admin.coupons.index'));

        $coupon = Coupon::query()->where('code', 'SPRING25')->firstOrFail();
        $this->assertDatabaseHas('coupons', [
            'id' => $coupon->id,
            'code' => 'SPRING25',
            'active' => true,
        ]);
        $this->get(route('admin.coupons.index'))
            ->assertOk()
            ->assertSee('Create')
            ->assertSee('Read')
            ->assertSee('Update')
            ->assertSee('Delete');

        $this->put(route('admin.coupons.update', $coupon), [
            'code' => 'spring25',
            'type' => 'fixed',
            'value' => 10,
            'active' => false,
        ])->assertRedirect(route('admin.coupons.index'));

        $this->assertDatabaseHas('coupons', [
            'id' => $coupon->id,
            'type' => 'fixed',
            'value' => 10,
            'active' => false,
        ]);

        $this->delete(route('admin.coupons.destroy', $coupon))
            ->assertRedirect(route('admin.coupons.index'));

        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);
    }

    public function test_coupon_creation_rejects_duplicate_codes_and_percentages_over_one_hundred(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));
        Coupon::query()->create([
            'code' => 'SPRING25',
            'type' => 'percent',
            'value' => 25,
            'active' => true,
        ]);

        $this->from(route('admin.coupons.create'))
            ->post(route('admin.coupons.store'), [
                'code' => 'spring25',
                'type' => 'percent',
                'value' => 10,
                'active' => true,
            ])
            ->assertRedirect(route('admin.coupons.create'))
            ->assertSessionHasErrors('code');

        $this->from(route('admin.coupons.create'))
            ->post(route('admin.coupons.store'), [
                'code' => 'TOO-MUCH',
                'type' => 'percent',
                'value' => 101,
                'active' => true,
            ])
            ->assertRedirect(route('admin.coupons.create'))
            ->assertSessionHasErrors('value');
    }

    public function test_admin_can_create_update_and_delete_page_hero(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));

        $this->post(route('admin.page-heroes.store'), [
            'slug' => 'new-page',
            'title' => 'New page title',
        ])->assertRedirect(route('admin.page-heroes.index'));

        $pageHero = PageHero::query()->where('slug', 'new-page')->firstOrFail();
        $this->assertDatabaseHas('page_heroes', [
            'id' => $pageHero->id,
            'title' => 'New page title',
        ]);
        $this->get(route('admin.page-heroes.index'))
            ->assertOk()
            ->assertSee('Create')
            ->assertSee('Read')
            ->assertSee('Update')
            ->assertSee('Delete');

        $this->put(route('admin.page-heroes.update', $pageHero), [
            'title' => 'Updated page title',
        ])->assertRedirect(route('admin.page-heroes.index'));

        $this->assertDatabaseHas('page_heroes', [
            'id' => $pageHero->id,
            'title' => 'Updated page title',
        ]);

        $this->delete(route('admin.page-heroes.destroy', $pageHero))
            ->assertRedirect(route('admin.page-heroes.index'));

        $this->assertDatabaseMissing('page_heroes', ['id' => $pageHero->id]);
    }

    public function test_admin_can_upload_replace_and_delete_a_package_photo(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));
        $agency = Agency::query()->create([
            'name' => 'Photo Test Agency',
            'contact_person' => 'Test Admin',
            'email' => 'photo-test@example.com',
            'phone' => '555-0100',
            'status' => 'approved',
        ]);
        $imageContents = file_get_contents(base_path('public/images/dest_machu_picchu_1775112348652.png'));
        $packageData = [
            'agency_id' => $agency->id,
            'name' => 'Photo Test Package',
            'category' => 'beach',
            'price' => 100,
            'duration' => '3 Days',
            'location' => 'Test Bay',
            'capacity' => 10,
            'status' => 'active',
        ];

        $this->post(route('admin.packages.store'), $packageData + [
            'image' => UploadedFile::fake()->createWithContent('package.png', $imageContents),
        ])->assertRedirect(route('admin.packages'));

        $package = Package::query()->where('name', 'Photo Test Package')->firstOrFail();
        $originalImage = $package->image_url;
        Storage::disk('public')->assertExists($originalImage);
        $imageUrl = Storage::disk('public')->url($originalImage);

        $this->get(route('admin.packages'))
            ->assertOk()
            ->assertSee($imageUrl, false)
            ->assertSee('Create')
            ->assertSee('Read')
            ->assertSee('Update')
            ->assertSee('Delete');
        $this->get(route('packages'))->assertOk()->assertSee($imageUrl, false);

        $this->put(route('admin.packages.update', $package), $packageData + [
            'image' => UploadedFile::fake()->createWithContent('replacement.png', $imageContents),
        ])->assertRedirect(route('admin.packages'));

        $package->refresh();
        $this->assertNotSame($originalImage, $package->image_url);
        Storage::disk('public')->assertMissing($originalImage);
        Storage::disk('public')->assertExists($package->image_url);

        $this->delete(route('admin.packages.destroy', $package))
            ->assertRedirect(route('admin.packages'));

        Storage::disk('public')->assertMissing($package->image_url);
    }

    public function test_hotel_actions_include_create_read_update_and_delete(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));
        Hotel::query()->create([
            'name' => 'Action Test Hotel',
            'city' => 'Test City',
            'country' => 'Test Country',
            'price_per_night' => 125,
            'rating' => 4.5,
            'status' => 'active',
            'description' => 'A hotel for the action menu test.',
        ]);

        $this->get(route('admin.hotels.index'))
            ->assertOk()
            ->assertSee('Create')
            ->assertSee('Read')
            ->assertSee('Update')
            ->assertSee('Delete')
            ->assertSee('hotelDetailsModal');
    }

    public function test_record_management_action_menus_include_all_crud_actions(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));
        Agency::query()->create([
            'name' => 'CRUD Test Agency',
            'contact_person' => 'Test Admin',
            'email' => 'crud-agency@example.com',
            'phone' => '555-0101',
            'status' => 'approved',
        ]);
        User::factory()->create(['name' => 'CRUD Test User']);
        Transport::query()->create([
            'name' => 'CRUD Test Transport',
            'type' => 'Bus',
            'price_per_trip' => 20,
            'status' => 'active',
        ]);
        Experience::query()->create([
            'title' => 'CRUD Test Experience',
            'description' => 'Experience details for the CRUD menu.',
            'is_active' => true,
            'sort_order' => 0,
        ]);
        Story::query()->create([
            'title' => 'CRUD Test Story',
            'excerpt' => 'Story details for the CRUD menu.',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->get(route('admin.agencies'))
            ->assertOk()
            ->assertSee('Create')
            ->assertSee('name="password"', false)
            ->assertSee('name="trade_license_number"', false)
            ->assertSee('name="business_document"', false)
            ->assertSee('Read')
            ->assertSee('Update')
            ->assertSee('Delete');

        $this->get(route('admin.users'))
            ->assertOk()
            ->assertSee('TravelNest user types')
            ->assertSee('Customer / General User')
            ->assertSee('Add User')
            ->assertSee('Create')
            ->assertSee('Read')
            ->assertSee('Update')
            ->assertSee('Delete');

        $this->get(route('admin.transport.index'))
            ->assertOk()
            ->assertSee('Create')
            ->assertSee('Read')
            ->assertSee('Update')
            ->assertSee('Delete');

        $this->get(route('admin.experiences.index'))
            ->assertOk()
            ->assertSee('Create')
            ->assertSee('Read')
            ->assertSee('Update')
            ->assertSee('Delete');

        $this->get(route('admin.stories.index'))
            ->assertOk()
            ->assertSee('Create')
            ->assertSee('Read')
            ->assertSee('Update')
            ->assertSee('Delete');
    }

    public function test_home_content_editor_renders_organized_sections(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));

        $this->get(route('admin.home-content.edit'))
            ->assertOk()
            ->assertSee('HOMEPAGE EDITOR')
            ->assertSee('Featured Destinations')
            ->assertSee('Stories Section')
            ->assertSee('Save Home Content');
    }
}
