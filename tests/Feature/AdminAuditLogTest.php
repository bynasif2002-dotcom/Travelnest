<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\Booking;
use App\Models\User;
use Database\Seeders\AdminAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminAccessSeeder::class);
    }

    public function test_admin_booking_changes_are_recorded_with_safe_before_and_after_values(): void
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

        $log = AdminAuditLog::query()
            ->where('subject_type', Booking::class)
            ->where('subject_id', (string) $booking->id)
            ->firstOrFail();

        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('updated', $log->action);
        $this->assertSame('pending', $log->before_values['status']);
        $this->assertSame('confirmed', $log->after_values['status']);

        $this->get(route('admin.activity'))
            ->assertOk()
            ->assertSee('Booking #' . $booking->id)
            ->assertSee('View changes');
    }

    public function test_admin_user_audit_never_records_passwords(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $target = User::factory()->create(['name' => 'Before Name']);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), [
                'name' => 'After Name',
                'email' => $target->email,
                'role' => 'customer',
                'status' => 'active',
                'password' => 'AChangedPassword123!',
            ])
            ->assertRedirect(route('admin.users'));

        $log = AdminAuditLog::query()
            ->where('subject_type', User::class)
            ->where('subject_id', (string) $target->id)
            ->latest()
            ->firstOrFail();

        $this->assertArrayNotHasKey('password', $log->before_values ?? []);
        $this->assertArrayNotHasKey('password', $log->after_values ?? []);
        $this->assertSame('Before Name', $log->before_values['name']);
        $this->assertSame('After Name', $log->after_values['name']);
    }

    public function test_staff_without_audit_permission_cannot_view_activity_log(): void
    {
        $staff = User::factory()->create([
            'role' => 'operations',
            'is_admin' => false,
        ]);
        $staff->assignRole('Operations');

        $this->actingAs($staff)
            ->get(route('admin.activity'))
            ->assertForbidden();
    }
}
