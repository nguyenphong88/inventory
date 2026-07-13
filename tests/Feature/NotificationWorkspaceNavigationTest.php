<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NotificationWorkspaceNavigationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_opening_notification_flashes_workspace_destination_before_redirect(): void
    {
        $user = User::query()->create([
            'name' => 'Quản trị kiểm thử',
            'email' => 'notification-workspace@example.test',
            'password' => 'password',
            'role' => 'super_admin',
            'active' => true,
        ]);
        $destination = url('/inventory?stock_status=out');
        $notification = UserNotification::query()->create([
            'user_id' => $user->id,
            'notification_key' => 'workspace-navigation-test',
            'title' => 'Sản phẩm hết hàng',
            'message' => 'Có sản phẩm hết hàng.',
            'url' => $destination,
        ]);

        $this->actingAs($user)
            ->get(route('notifications.open', $notification))
            ->assertRedirect($destination)
            ->assertSessionHas('workspace_reopen_url', $destination);

        $this->assertNotNull($notification->fresh()->read_at);
    }
}
