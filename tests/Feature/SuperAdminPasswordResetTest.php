<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SuperAdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_super_admin_can_reset_password_from_the_email_link(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'role' => 'super_admin',
            'is_admin' => true,
            'status' => 'active',
        ]);

        $this->from(route('super-admin.password.request'))
            ->post(route('super-admin.password.email'), ['email' => $user->email])
            ->assertRedirect(route('super-admin.password.request'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
        $notification = Notification::sent($user, ResetPassword::class)->first();

        $this->get(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ]))
            ->assertOk()
            ->assertSee('Choose a new password');

        $newPassword = 'ChangedSuperAdminPassword2026!';
        $this->post(route('super-admin.password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])
            ->assertRedirect(route('super-admin.login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
    }

    public function test_password_reset_request_does_not_send_links_to_non_super_admins(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'role' => 'customer',
            'is_admin' => false,
            'status' => 'active',
        ]);

        $this->from(route('super-admin.password.request'))
            ->post(route('super-admin.password.email'), ['email' => $user->email])
            ->assertRedirect(route('super-admin.password.request'))
            ->assertSessionHas('status');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }
}
