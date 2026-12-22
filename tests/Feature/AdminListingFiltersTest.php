<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class AdminListingFiltersTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_admin_product_filters_apply_category_price_and_sort(): void
    {
        $admin = $this->admin();
        $category = $this->category(['name' => 'Computers', 'slug' => 'computers']);
        $this->product([
            'category_id' => $category->id,
            'name' => 'Budget computer',
            'slug' => 'budget-computer',
            'price' => '100.00',
        ]);
        $this->product([
            'category_id' => $category->id,
            'name' => 'Premium computer',
            'slug' => 'premium-computer',
            'price' => '900.00',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.index', [
                'category_id' => $category->id,
                'min_price' => 500,
                'sort' => 'price_desc',
            ]))
            ->assertOk()
            ->assertSee('Premium computer')
            ->assertDontSee('Budget computer')
            ->assertSee('name="brand_id"', false)
            ->assertSee('name="sort"', false);
    }

    public function test_admin_order_filters_use_real_order_and_payment_statuses(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $matching = $this->order($customer, [
            'status' => 'processing',
            'payment_status' => 'paid',
            'order_number' => 'FILTER-MATCH',
        ]);
        $this->order($customer, [
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'order_number' => 'FILTER-OTHER',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.index', [
                'status' => 'processing',
                'payment_status' => 'paid',
                'sort' => 'total_desc',
            ]))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1 && $orders->first()->is($matching))
            ->assertSee($matching->order_number)
            ->assertDontSee('value="completed"', false)
            ->assertSee('name="from"', false);
    }

    public function test_admin_user_filters_match_roles_and_account_status(): void
    {
        $admin = $this->admin();
        $role = Role::firstOrCreate(['slug' => 'catalog-manager'], ['name' => 'Catalog Manager']);
        $matching = $this->customer(['name' => 'Matching User', 'is_active' => false]);
        $matching->roles()->attach($role);
        $other = $this->customer(['name' => 'Other User', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => $role->slug, 'status' => 'inactive']))
            ->assertOk()
            ->assertSee($matching->name)
            ->assertDontSee($other->name)
            ->assertSee('name="sort"', false);
    }
}
