<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $response = $this->get($this->adminUri());

        $this->assertContains($response->status(), [302, 401, 403]);

        if ($response->isRedirect()) {
            $response->assertRedirectContains('login');
        }
    }

    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $user = $this->customer();

        $response = $this->actingAs($user)->get($this->adminUri());

        $this->assertContains($response->status(), [302, 401, 403]);
    }

    public function test_admin_can_access_dashboard_and_products(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get($this->adminUri())->assertOk();

        $productsUri = Route::has('admin.products.index') ? route('admin.products.index') : '/admin/products';
        $this->actingAs($admin)->get($productsUri)->assertOk();
    }

    public function test_order_status_form_uses_the_registered_patch_method(): void
    {
        $admin = $this->admin();
        $order = $this->order($this->customer());

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('name="_method" value="PATCH"', false);
    }

    public function test_order_status_route_accepts_put_from_an_already_open_form(): void
    {
        $admin = $this->admin();
        $order = $this->order($this->customer());

        $this->actingAs($admin)
            ->put(route('admin.orders.updateStatus', $order), ['status' => 'processing'])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame('processing', $order->fresh()->status);
    }

    public function test_admin_dashboard_displays_operational_insights_and_quick_actions(): void
    {
        $response = $this->actingAs($this->admin())->get($this->adminUri());

        $response->assertOk()
            ->assertSee('Revenue trend')
            ->assertSee('Top products')
            ->assertSee('Sales by category')
            ->assertSee('Pending payments')
            ->assertSee('Recent activity')
            ->assertSee('Add product')
            ->assertSee('Create order');
    }

    public function test_dashboard_custom_range_rejects_invalid_dates_and_excessive_periods(): void
    {
        $admin = $this->admin();
        $dashboardUri = route('admin.dashboard');

        $this->actingAs($admin)
            ->get($dashboardUri.'?range=custom&from=not-a-date')
            ->assertSessionHasErrors('from');

        $this->actingAs($admin)
            ->get($dashboardUri.'?range=custom&from=2024-01-01&to=2026-01-01')
            ->assertSessionHasErrors('to');
    }

    private function adminUri(): string
    {
        return Route::has('admin.dashboard') ? route('admin.dashboard') : '/admin';
    }
}
