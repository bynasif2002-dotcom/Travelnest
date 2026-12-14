<?php
namespace Tests\Feature;
use App\Models\User;
use Database\Seeders\AdminAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdminAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminAccessSeeder::class);
    }

    public function test_operations_staff_can_access_operations_but_not_finance_or_user_management(): void
    {
        $user = $this->staffUser('operations', 'Operations');
        $this->actingAs($user);

        $this->get(route('admin.bookings'))->assertOk();
        $this->get(route('admin.packages'))->assertOk();
        $this->get(route('admin.payments'))->assertForbidden();
        $this->get(route('admin.users'))->assertForbidden();
    }

    public function test_finance_staff_can_access_payments_and_reports_but_not_bookings(): void
    {
        $user = $this->staffUser('finance', 'Finance');
        $this->actingAs($user);

        $this->get(route('admin.payments'))->assertOk();
        $this->get(route('admin.reports'))->assertOk();
        $this->get(route('admin.bookings'))->assertForbidden();
    }

    public function test_content_editor_access_is_limited_to_cms(): void
    {
        $user = $this->staffUser('content_editor', 'Content Editor');
        $this->actingAs($user);

        $this->get(route('admin.experiences.index'))->assertOk();
        $this->get(route('admin.users'))->assertForbidden();
        $this->get(route('admin.bookings'))->assertForbidden();
    }

    public function test_admin_can_create_staff_with_a_required_strong_password(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $this->actingAs($admin);

        $this->from(route('admin.users'))
            ->post(route('admin.users.store'), [
                'name' => 'Operations User',
                'email' => 'operations@example.test',
                'role' => 'operations',
                'status' => 'active',
                'password' => 'short',
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('password');

        $this->post(route('admin.users.store'), [
            'name' => 'Operations User',
            'email' => 'operations@example.test',
            'role' => 'operations',
            'status' => 'active',
            'password' => 'SafeOperationsPass1!',
        ])->assertRedirect(route('admin.users'));

        /** @var User $staff */
        $staff = User::query()->where('email', 'operations@example.test')->firstOrFail();
        $this->assertTrue($staff->hasRole('Operations'));

        $this->actingAs($staff)
            ->get(route('admin.bookings'))
            ->assertOk();
    }

    public function test_staff_can_sign_in_through_the_admin_login(): void
    {
        $staff = $this->staffUser('finance', 'Finance');
        $staff->forceFill(['password' => 'StaffPassword123!'])->save();

        $this->post('/admin/login', [
            'email' => $staff->email,
            'password' => 'StaffPassword123!',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_inactive_admin_cannot_sign_in_through_the_admin_login(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'status' => 'suspended',
            'password' => 'InactiveAdminPassword123!',
        ]);

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'InactiveAdminPassword123!',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    private function staffUser(string $role, string $spatieRole): User
    {
        $user = User::factory()->create([
            'role' => $role,
            'is_admin' => false,
        ]);
        $user->assignRole($spatieRole);

        return $user;
    }
}
