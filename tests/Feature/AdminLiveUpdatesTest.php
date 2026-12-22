<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class AdminLiveUpdatesTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_admin_live_snapshot_contains_counts_and_order_notifications(): void
    {
        $admin = $this->admin();
        $this->order($this->customer());

        $notification = $admin->notifications()->where('channel', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->getJson(route('admin.live'))
            ->assertOk()
            ->assertJsonPath('counts.orders', 1)
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.title', 'New order received');

        $this->patchJson(route('admin.notifications.read', $notification))
            ->assertOk()
            ->assertJsonPath('read', true);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_admin_live_snapshot_is_not_available_to_customers(): void
    {
        $this->actingAs($this->customer())
            ->getJson(route('admin.live'))
            ->assertForbidden();
    }
}
