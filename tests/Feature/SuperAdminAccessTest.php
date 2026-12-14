<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminAccessSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminAccessSeeder::class);
    }

    public function test_super_admin_has_a_dedicated_login_page(): void
    {
        $this->get(route('super-admin.login'))
            ->assertOk()
            ->assertSee('Sign in as Super Admin')
            ->assertSee('Remember me')
            ->assertSee('Forgot password?')
            ->assertSee('Sign in')
            ->assertDontSee('Agency portal')
            ->assertSee(route('super-admin.login.submit'));
    }

    public function test_unauthenticated_super_admin_routes_redirect_to_the_dedicated_login(): void
    {
        $this->get(route('super-admin.dashboard'))
            ->assertRedirect(route('super-admin.login'));
    }

    public function test_active_super_admin_can_sign_in_and_open_the_platform_dashboard(): void
    {
        $password = 'SecureSuperAdminPassword2026!';
        $user = User::factory()->create([
            'role' => 'super_admin',
            'is_admin' => true,
            'status' => 'active',
            'password' => $password,
        ]);

        $this->post(route('super-admin.login.submit'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('super-admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('Super Admin command center')
            ->assertSee('Platform modules');
        $this->get(route('admin.users'))->assertOk();
    }

    public function test_regular_customer_can_sign_in_through_the_standard_login(): void
    {
        $password = 'CustomerPassword123!';
        $user = User::factory()->create([
            'role' => 'user',
            'is_admin' => false,
            'status' => 'active',
            'password' => $password,
        ]);

        $this->followingRedirects()->post(route('login.submit'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertOk();

        $this->assertAuthenticatedAs($user);
    }

    public function test_standard_login_rejects_admin_and_super_admin_accounts(): void
    {
        foreach (['admin', 'super_admin'] as $role) {
            $password = 'PortalPassword123!';
            $user = User::factory()->create([
                'role' => $role,
                'is_admin' => true,
                'status' => 'active',
                'password' => $password,
            ]);

            $this->post(route('login.submit'), [
                'email' => $user->email,
                'password' => $password,
            ])
                ->assertSessionHasErrors('login', null, 'login')
                ->assertSessionHas('show_login', true);

            $this->assertGuest();
        }
    }

    public function test_standard_admin_cannot_sign_in_to_or_open_super_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'status' => 'active',
            'password' => 'AdminPassword123!',
        ]);

        $this->actingAs($admin)
            ->get(route('super-admin.dashboard'))
            ->assertForbidden();

        auth()->logout();
        $this->post(route('super-admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'AdminPassword123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_super_admin_must_be_active_to_access_the_portal(): void
    {
        $user = User::factory()->create([
            'role' => 'super_admin',
            'is_admin' => true,
            'status' => 'suspended',
        ]);

        $this->actingAs($user)
            ->get(route('super-admin.dashboard'))
            ->assertForbidden();
    }

    public function test_regular_admin_cannot_assign_the_super_admin_role(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->post(route('admin.users.store'), [
                'name' => 'Unauthorized Super Admin',
                'email' => 'unauthorized-super-admin@example.test',
                'role' => 'super_admin',
                'status' => 'active',
                'password' => 'StrongSuperAdminPassword!',
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'unauthorized-super-admin@example.test']);
    }

    public function test_regular_admin_cannot_edit_or_delete_a_super_admin_account(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_admin' => true,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $superAdmin), [
                'name' => $superAdmin->name,
                'email' => $superAdmin->email,
                'role' => 'super_admin',
                'status' => 'suspended',
            ])
            ->assertForbidden();

        $this->delete(route('admin.users.destroy', $superAdmin))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $superAdmin->id, 'status' => 'active']);
    }

    public function test_dedicated_seeder_creates_only_the_configured_super_admin(): void
    {
        config([
            'services.super_admin.name' => 'Configured Super Admin',
            'services.super_admin.email' => 'root@example.test',
            'services.super_admin.password' => 'SecureConfiguredPassword2026!',
        ]);

        $this->seed(SuperAdminSeeder::class);

        $user = User::query()->where('email', 'root@example.test')->firstOrFail();
        $this->assertSame('super_admin', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertTrue($user->hasRole('Super Admin'));
        $this->assertTrue(Hash::check('SecureConfiguredPassword2026!', $user->password));
        $this->assertDatabaseCount('users', 1);
    }
}
