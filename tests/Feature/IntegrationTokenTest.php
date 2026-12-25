<?php

namespace Tests\Feature;

use App\Models\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class IntegrationTokenTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_admin_can_create_a_token_with_scopes_and_revoke_it(): void
    {
        config(['auth.require_admin_2fa' => false]);
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.api-tokens.store'), [
            'platform' => 'Inventory Sync',
            'label' => 'Warehouse connector',
            'access_level' => 'read_write',
            'expires_at' => now()->addDays(30)->toDateString(),
        ]);

        $response->assertRedirect(route('admin.api-tokens.index'))
            ->assertSessionHas('generatedToken');
        $token = $admin->tokens()->firstOrFail();
        $this->assertSame(['catalog:read', 'catalog:write'], $token->abilities);
        $this->assertStringStartsWith('integration:inventory-sync:', $token->name);
        $this->assertNotSame(session('generatedToken'), $token->token);

        $this->actingAs($admin)
            ->delete(route('admin.api-tokens.destroy', $token->id))
            ->assertRedirect(route('admin.api-tokens.index'));

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->id]);
    }

    public function test_read_only_token_can_read_products_but_cannot_write(): void
    {
        config(['auth.require_admin_2fa' => false]);
        $user = $this->admin();
        $category = $this->category();
        $token = $user->createToken('integration:read-only:catalog', ['catalog:read']);
        $headers = ['Authorization' => 'Bearer '.$token->plainTextToken];

        $this->withHeaders($headers)->getJson('/api/integration/v1/products')->assertOk();
        $this->withHeaders($headers)->getJson('/api/integration/v1/categories')->assertOk();
        $this->withHeaders($headers)->postJson('/api/integration/v1/products', [
            'category_id' => $category->id,
            'name' => 'Scoped product',
            'price' => 100,
        ])->assertForbidden();
    }

    public function test_read_write_token_can_create_and_update_a_product(): void
    {
        config(['auth.require_admin_2fa' => false]);
        $user = $this->admin();
        $category = $this->category();
        $token = $user->createToken('integration:storefront:catalog', ['catalog:read', 'catalog:write']);
        $headers = ['Authorization' => 'Bearer '.$token->plainTextToken];

        $created = $this->withHeaders($headers)->postJson('/api/integration/v1/products', [
            'category_id' => $category->id,
            'name' => 'API created product',
            'price' => 1500,
            'stock_quantity' => 3,
            'primary_image_url' => '/storage/products/item.webp',
        ])->assertCreated()->assertJsonPath('data.name', 'API created product');

        $productId = (int) $created->json('data.id');
        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'is_active' => false,
            'stock_quantity' => 3,
        ]);
        $this->assertSame(3, (int) Inventory::query()->where('product_id', $productId)->value('quantity'));
        $this->withHeaders($headers)->getJson('/api/integration/v1/products')->assertOk()
            ->assertJsonFragment(['name' => 'API created product']);

        $this->withHeaders($headers)->patchJson('/api/integration/v1/products/api-created-product', [
            'price' => 1400,
            'is_active' => true,
        ])->assertOk()->assertJsonPath('data.price', 1400);
    }

    public function test_regular_customer_api_token_cannot_access_platform_endpoints(): void
    {
        $customer = $this->customer();
        $token = $customer->createToken('api');
        $headers = ['Authorization' => 'Bearer '.$token->plainTextToken];

        $this->withHeaders($headers)->getJson('/api/integration/v1/categories')->assertForbidden();
        $this->withHeaders($headers)->getJson('/api/integration/v1/products')->assertForbidden();
    }
}
