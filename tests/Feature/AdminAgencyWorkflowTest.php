<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAgencyWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_the_complete_agency_lifecycle(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));

        $this->post(route('admin.agencies.store'), [
            'name' => 'Lifecycle Agency',
            'contact_person' => 'Agency Owner',
            'email' => 'lifecycle@example.test',
            'phone' => '0123456789',
            'password' => 'AgencyPassword123!',
            'status' => 'pending',
            'trade_license_number' => 'TRADE-100',
            'business_document' => UploadedFile::fake()->create(
                'license.pdf',
                100,
                'application/pdf'
            ),
        ])->assertRedirect(route('admin.agencies'))
            ->assertSessionHas('success');

        $agency = Agency::query()->where('email', 'lifecycle@example.test')->firstOrFail();
        $originalDocument = $agency->business_document;
        Storage::disk('public')->assertExists($originalDocument);

        $this->get(route('admin.agencies', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Lifecycle Agency');

        $this->put(route('admin.agencies.update', $agency), [
            'name' => 'Lifecycle Agency Updated',
            'contact_person' => 'Agency Owner',
            'email' => 'lifecycle@example.test',
            'phone' => '0123456789',
            'status' => 'pending',
            'trade_license_number' => 'TRADE-100',
            'business_document' => UploadedFile::fake()->create(
                'replacement.pdf',
                120,
                'application/pdf'
            ),
        ])->assertRedirect(route('admin.agencies'))
            ->assertSessionHas('success');

        $agency->refresh();
        $replacementDocument = $agency->business_document;
        $this->assertNotSame($originalDocument, $replacementDocument);
        Storage::disk('public')->assertMissing($originalDocument);
        Storage::disk('public')->assertExists($replacementDocument);

        $this->put(route('admin.agencies.approve', $agency))
            ->assertRedirect(route('admin.agencies'))
            ->assertSessionHas('success');

        $agency->refresh();
        $this->assertSame('approved', $agency->status);
        $this->assertNotNull($agency->approved_at);
        $this->assertNull($agency->rejected_at);

        $this->post(route('agency.login.submit'), [
            'email' => $agency->email,
            'password' => 'AgencyPassword123!',
        ])->assertRedirect(route('agency.dashboard'));

        $this->put(route('admin.agencies.reject', $agency))
            ->assertRedirect(route('admin.agencies'))
            ->assertSessionHas('success');

        $agency->refresh();
        $this->assertSame('rejected', $agency->status);
        $this->assertNotNull($agency->rejected_at);

        $this->delete(route('admin.agencies.destroy', $agency))
            ->assertRedirect(route('admin.agencies'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('agencies', ['id' => $agency->id]);
        Storage::disk('public')->assertMissing($replacementDocument);
    }
}
