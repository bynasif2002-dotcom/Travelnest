<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Package;
use App\Models\PackageReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPackageReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_moderate_and_delete_package_reviews(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));

        $agency = Agency::query()->create([
            'name' => 'Review Agency',
            'contact_person' => 'Review Owner',
            'email' => 'reviews@example.test',
            'phone' => '0123456789',
            'status' => 'approved',
        ]);
        $package = Package::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Review Package',
            'category' => 'beach',
            'price' => 100,
            'duration' => '3 Days',
            'location' => 'Review Bay',
            'capacity' => 10,
            'status' => 'active',
        ]);

        $pendingReview = PackageReview::query()->create([
            'package_id' => $package->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 4,
            'title' => 'Pending review',
            'comment' => 'This review is waiting for moderation.',
            'status' => 'pending',
            'verified_purchase' => true,
        ]);
        $approvedReview = PackageReview::query()->create([
            'package_id' => $package->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 5,
            'title' => 'Approved review',
            'comment' => 'This review has already been approved.',
            'status' => 'approved',
            'verified_purchase' => true,
        ]);

        $this->get(route('admin.reviews', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('This review is waiting for moderation.')
            ->assertDontSee('This review has already been approved.');

        $this->put(route('admin.reviews.update', $pendingReview), [
            'status' => 'approved',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('package_reviews', [
            'id' => $pendingReview->id,
            'status' => 'approved',
        ]);

        $this->from(route('admin.reviews'))
            ->put(route('admin.reviews.update', $pendingReview), [
                'status' => 'invalid',
            ])
            ->assertRedirect(route('admin.reviews'))
            ->assertSessionHasErrors('status');

        $this->from(route('admin.reviews'))
            ->get(route('admin.reviews', ['status' => 'invalid']))
            ->assertRedirect(route('admin.reviews'))
            ->assertSessionHasErrors('status');

        $this->delete(route('admin.reviews.destroy', $approvedReview))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('package_reviews', [
            'id' => $approvedReview->id,
        ]);
    }
}
