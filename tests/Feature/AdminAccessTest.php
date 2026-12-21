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

    private function adminUri(): string
    {
        return Route::has('admin.dashboard') ? route('admin.dashboard') : '/admin';
    }
}
