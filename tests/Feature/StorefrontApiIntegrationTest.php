<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class StorefrontApiIntegrationTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_home_page_uses_ssr_catalog_without_window_et_data_or_demo_text(): void
    {
        config(['services.payments.sandbox_ui' => false]);

        $category = $this->category(['name' => 'Laptops', 'slug' => 'laptops']);
        $this->product([
            'category_id' => $category->id,
            'name' => 'Aero 14 Ultrabook',
            'slug' => 'aero-14-ultrabook',
            'price' => '849.00',
            'is_active' => true,
            'is_in_stock' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Aero 14 Ultrabook', false)
            ->assertSee('name="csrf-token"', false)
            ->assertDontSee('window.ET_DATA', false)
            ->assertDontSee('Payments in this demo are simulated', false)
            ->assertDontSee('Contact page is a demo', false)
            ->assertDontSee('Test a failed payment', false);
    }

    public function test_xss_payload_in_product_name_is_escaped_in_ssr_storefront(): void
    {
        $payload = '<script>alert("xss")</script>';
        $category = $this->category(['name' => 'Laptops', 'slug' => 'laptops']);
        $this->product([
            'category_id' => $category->id,
            'name' => $payload,
            'slug' => 'safe-product',
            'is_active' => true,
            'is_in_stock' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee($payload, false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_catalog_home_and_product_filters_return_real_db_fields(): void
    {
        $laptops = $this->category(['name' => 'Laptops', 'slug' => 'laptops']);
        $gaming = $this->category(['name' => 'Gaming', 'slug' => 'gaming']);

        $aero = $this->product([
            'category_id' => $laptops->id,
            'name' => 'Aero 14',
            'slug' => 'aero-14',
            'price' => '800.00',
            'rating_average' => '4.80',
            'is_in_stock' => true,
            'primary_image_url' => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=900',
            'meta' => ['home_id' => 1],
        ]);
        $this->product([
            'category_id' => $gaming->id,
            'name' => 'Budget Mat',
            'slug' => 'budget-mat',
            'price' => '25.00',
            'rating_average' => '3.90',
            'is_in_stock' => false,
        ]);

        Review::query()->create([
            'product_id' => $aero->id,
            'rating' => 5,
            'title' => 'Great machine',
            'body' => 'Fast and quiet.',
            'is_approved' => true,
            'is_verified_purchase' => true,
        ]);

        $home = $this->getJson('/api/catalog/home')->assertOk();
        $home->assertJsonPath('currency', 'ETB');
        $home->assertJsonPath('fleet.0.pid', $aero->id);
        $this->assertNotEmpty($home->json('products'));
        $this->assertSame('/assets/img/product-placeholder.svg', collect($home->json('products'))->firstWhere('id', $aero->id)['primary_image_url']);

        $filtered = $this->getJson('/api/catalog/products?category=Laptops&in_stock=1&min_rating=4.5&min_price=500&max_price=1000&sort=price_asc')
            ->assertOk();
        $this->assertCount(1, $filtered->json('data'));
        $filtered->assertJsonPath('data.0.id', $aero->id);
        $filtered->assertJsonPath('data.0.rating', 5);
        $filtered->assertJsonPath('data.0.reviews_count', 1);
        $filtered->assertJsonPath('data.0.primary_image_url', '/assets/img/product-placeholder.svg');
    }

    public function test_storefront_filters_by_brand_and_discounted_price(): void
    {
        $brand = Brand::query()->create([
            'name' => 'Aster',
            'slug' => 'aster',
            'is_active' => true,
        ]);
        $sale = $this->product([
            'brand_id' => $brand->id,
            'name' => 'Aster sale laptop',
            'slug' => 'aster-sale-laptop',
            'price' => '500.00',
            'compare_at_price' => '650.00',
            'is_active' => true,
        ]);
        $this->product([
            'name' => 'Regular laptop',
            'slug' => 'regular-laptop',
            'price' => '500.00',
            'compare_at_price' => null,
            'is_active' => true,
        ]);

        $this->getJson('/api/catalog/products?brand_id='.$brand->id.'&on_sale=1&min_discount=10')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sale->id)
            ->assertJsonPath('data.0.brand.name', 'Aster');

        $this->getJson('/api/catalog/products?brand_id='.$brand->id.'&min_discount=25')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_home_page_exposes_advanced_catalog_filter_controls(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="toggleFilters"', false)
            ->assertSee('id="filtersPanel"', false)
            ->assertSee('id="fBrand"', false)
            ->assertSee('id="fSale"', false)
            ->assertSee('id="minDiscount"', false)
            ->assertSee('id="activeFilters"', false)
            ->assertDontSee('Switch language');
    }

    public function test_guest_cart_cookie_is_http_only_and_merges_on_api_login(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 5);

        $add = $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertStatus(201);

        $cookie = $add->getCookie('cart_token', false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', strtolower((string) $cookie->getSameSite()));

        $guestToken = (string) $add->headers->get('X-Cart-Token');
        $user = $this->customer(['email' => 'merger@example.test']);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'merger@example.test',
            'password' => 'password123',
        ], ['X-Cart-Token' => $guestToken])->assertOk();

        $this->withToken((string) $login->json('token'))
            ->getJson('/api/cart')
            ->assertOk()
            ->assertJsonPath('item_count', 2)
            ->assertJsonPath('subtotal', 1000);

        $this->assertSame(1, Cart::where('user_id', $user->id)->count());
    }

    public function test_quote_works_without_contact_fields_and_rejects_client_prices(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 5);

        $this->postJson('/api/checkout/quote', [
            'items' => [['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 2]],
        ])->assertOk()
            ->assertJsonPath('subtotal', 1000)
            ->assertJsonPath('total', 1000)
            ->assertJsonPath('currency', 'ETB');

        $this->postJson('/api/checkout/quote', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'grand_total' => '0.01',
        ])->assertStatus(422);
    }

    public function test_guest_checkout_is_idempotent_and_protects_payment_confirmation_with_signed_token(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 5);

        $add = $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertStatus(201);
        $guestToken = (string) $add->headers->get('X-Cart-Token');

        $key = (string) Str::uuid();
        $first = $this->postJson('/api/checkout/order', $this->checkoutPayload([
            'email' => 'guestbuyer@example.test',
        ]), ['X-Cart-Token' => $guestToken, 'Idempotency-Key' => $key])->assertStatus(201);

        $second = $this->postJson('/api/checkout/order', $this->checkoutPayload([
            'email' => 'guestbuyer@example.test',
        ]), ['X-Cart-Token' => $guestToken, 'Idempotency-Key' => $key])->assertStatus(200);

        $orderId = (int) $first->json('data.id');
        $orderToken = (string) $first->json('order_token');

        $this->assertSame($orderId, (int) $second->json('data.id'));
        $this->assertSame(1, Order::count());
        $this->assertNotSame('', $orderToken);

        $this->postJson('/api/payments/'.$orderId.'/confirm', [
            'gateway' => 'sandbox',
        ])->assertUnauthorized();

        $this->postJson('/api/payments/'.$orderId.'/confirm', [
            'gateway' => 'sandbox',
        ], ['X-Order-Token' => 'forged-token'])->assertUnauthorized();

        $this->postJson('/api/payments/'.$orderId.'/confirm', [
            'gateway' => 'sandbox',
        ], ['X-Order-Token' => $orderToken])
            ->assertOk()
            ->assertJsonPath('data.status', 'captured');
    }

    public function test_order_tracking_requires_matching_number_and_email(): void
    {
        $user = $this->customer(['email' => 'buyer@example.test']);
        $order = $this->order($user, [
            'order_number' => 'ET-20261221-ABCDEF',
            'customer_email' => 'buyer@example.test',
            'grand_total' => '500.00',
        ]);

        $this->postJson('/api/orders/track', [
            'order_number' => $order->order_number,
            'email' => 'BUYER@example.test',
        ])->assertOk()->assertJsonPath('data.order_number', 'ET-20261221-ABCDEF');

        $this->postJson('/api/orders/track', [
            'order_number' => $order->order_number,
            'email' => 'wrong@example.test',
        ])->assertNotFound();

        $this->post('/orders/track', [
            'order_number' => $order->order_number,
            'email' => 'buyer@example.test',
        ])->assertOk()->assertSee('ET-20261221-ABCDEF', false);
    }

    public function test_customer_auth_pages_and_my_orders_flow_work_without_demo_credentials(): void
    {
        Role::firstOrCreate(['slug' => 'customer'], ['name' => 'Customer', 'is_default' => true]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('admin@easytech.test', false)
            ->assertDontSee('cdn.tailwindcss.com', false);

        $this->get('/register')->assertOk();

        $this->post('/register', [
            'name' => 'Selam Tesfaye',
            'email' => 'selam@example.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect(route('orders.index'));

        $user = User::where('email', 'selam@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('customer'));

        $product = $this->product(['price' => '750.00']);
        $variant = $this->variant($product, ['price' => '750.00']);
        $this->inventory($product, $variant, 5);
        $order = $this->order($user, [
            'order_number' => 'ET-20261221-MYORD1',
            'status' => 'pending',
            'grand_total' => '750.00',
        ]);
        $this->orderItem($order, $product, $variant, 1);

        $this->actingAs($user)
            ->get('/orders')
            ->assertOk()
            ->assertSee('ET-20261221-MYORD1', false);

        $this->actingAs($user)
            ->post('/orders/'.$order->id.'/cancel')
            ->assertRedirect(route('orders.index'));

        $this->assertSame('cancelled', (string) $order->fresh()->status);
    }
}
