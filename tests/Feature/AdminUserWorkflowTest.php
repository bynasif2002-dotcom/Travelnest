<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminAccessSeeder::class);
    }

    public function test_admin_can_manage_staff_and_filters_reject_invalid_values(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $this->actingAs($admin);

        $this->post(route('admin.users.store'), [
            'name' => 'Workflow Staff',
            'email' => 'workflow-staff@example.test',
            'role' => 'operations',
            'status' => 'active',
            'password' => 'StrongOperationsPass1!',
        ])->assertRedirect(route('admin.users'));

        $staff = User::query()->where('email', 'workflow-staff@example.test')->firstOrFail();
        $this->assertTrue($staff->hasRole('Operations'));

        $this->from(route('admin.users'))
            ->put(route('admin.users.update', $staff), [
                'name' => 'Workflow Staff',
                'email' => $staff->email,
                'role' => 'finance',
                'status' => 'active',
                'password' => 'ShortPass1!',
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('password');

        $this->put(route('admin.users.update', $staff), [
            'name' => 'Workflow Staff Updated',
            'email' => $staff->email,
            'role' => 'finance',
            'status' => 'active',
            'password' => 'StrongUpdatedFinancePass1!',
        ])->assertRedirect(route('admin.users'))
            ->assertSessionHas('success');

        $staff->refresh();
        $this->assertSame('finance', $staff->role);
        $this->assertTrue($staff->hasRole('Finance'));
        $this->assertFalse($staff->hasRole('Operations'));
        $this->assertTrue(Hash::check('StrongUpdatedFinancePass1!', $staff->password));

        $this->get(route('admin.users', [
            'role' => 'finance',
            'status' => 'active',
        ]))->assertOk()
            ->assertSee('Workflow Staff Updated');

        $this->from(route('admin.users'))
            ->get(route('admin.users', ['role' => 'invalid']))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('role');

        $this->delete(route('admin.users.destroy', $staff))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }
}
