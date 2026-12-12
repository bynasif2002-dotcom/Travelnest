<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNotificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_scopes_keep_other_admins_private_and_mark_only_visible_rows_read(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);
        $otherAdmin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);

        AdminNotification::query()->create([
            'user_id' => $admin->id,
            'type' => 'agency',
            'title' => 'Admin read notification',
            'message' => 'Visible to the current admin.',
            'is_read' => true,
        ]);
        AdminNotification::query()->create([
            'user_id' => $otherAdmin->id,
            'type' => 'agency',
            'title' => 'Other admin read notification',
            'message' => 'Private to another admin.',
            'is_read' => true,
        ]);
        AdminNotification::query()->create([
            'user_id' => null,
            'type' => 'agency',
            'title' => 'Global read notification',
            'message' => 'Visible to every admin.',
            'is_read' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.notifications', ['status' => 'read']))
            ->assertOk()
            ->assertSee('Admin read notification')
            ->assertSee('Global read notification')
            ->assertDontSee('Other admin read notification');

        $otherNotification = AdminNotification::query()
            ->where('title', 'Other admin read notification')
            ->firstOrFail();

        $this->patch(route('admin.notifications.read', $otherNotification))
            ->assertForbidden();

        $adminUnread = AdminNotification::query()->create([
            'user_id' => $admin->id,
            'type' => 'agency',
            'title' => 'Admin unread notification',
            'message' => 'Mark this one read.',
            'is_read' => false,
        ]);
        $otherUnread = AdminNotification::query()->create([
            'user_id' => $otherAdmin->id,
            'type' => 'agency',
            'title' => 'Other admin unread notification',
            'message' => 'Leave this one unread.',
            'is_read' => false,
        ]);
        $globalUnread = AdminNotification::query()->create([
            'user_id' => null,
            'type' => 'agency',
            'title' => 'Global unread notification',
            'message' => 'Mark this global one read.',
            'is_read' => false,
        ]);

        $this->post(route('admin.notifications.markAll'))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('admin_notifications', [
            'id' => $adminUnread->id,
            'is_read' => true,
        ]);
        $this->assertDatabaseHas('admin_notifications', [
            'id' => $globalUnread->id,
            'is_read' => true,
        ]);
        $this->assertDatabaseHas('admin_notifications', [
            'id' => $otherUnread->id,
            'is_read' => false,
        ]);
    }
}
