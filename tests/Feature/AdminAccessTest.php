<?php

namespace Tests\Feature;

use App\Models\UserSession;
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

        $dashboardResponse = $this->actingAs($admin)->get($this->adminUri());
        $dashboardResponse->assertOk()
            ->assertSee('x-data="dashboardRange"', false)
            ->assertDontSee('x-data="{', false);

        $productsUri = Route::has('admin.products.index') ? route('admin.products.index') : '/admin/products';
        $this->actingAs($admin)->get($productsUri)
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('<h1', false)
            ->assertSee('Catalog')
            ->assertSee('Products')
            ->assertSee('Add product');

        $this->actingAs($admin)->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('x-data="productForm"', false)
            ->assertSee('x-data="productMediaUpload"', false)
            ->assertSee('form="product-form"', false)
            ->assertDontSee('x-data="{', false);

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Export sales')
            ->assertSee('Top customers');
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

    public function test_sensitive_user_and_session_actions_require_recent_password_confirmation(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $session = UserSession::query()->create([
            'user_id' => $customer->id,
            'session_id' => 'session-to-revoke',
            'last_activity_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggleActive', $customer))
            ->assertRedirect(route('password.confirm'));

        $this->actingAs($admin)
            ->post(route('admin.sessions.revoke', $session))
            ->assertRedirect(route('password.confirm'));
    }

    private function adminUri(): string
    {
        return Route::has('admin.dashboard') ? route('admin.dashboard') : '/admin';
    }
}
