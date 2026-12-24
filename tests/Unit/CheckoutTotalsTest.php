<?php

namespace Tests\Unit;

use App\Repositories\CartRepository;
use App\Repositories\CatalogRepository;
use App\Repositories\DeliveryZoneRepository;
use App\Repositories\OrderRepository;
use App\Services\CartService;
use App\Services\CatalogService;
use App\Services\CheckoutService;
use App\Services\InventoryService;
use App\Services\OrderService;
use Mockery;
use PHPUnit\Framework\TestCase;

class CheckoutTotalsTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_totals_applies_shipping_and_free_shipping_threshold_and_tax(): void
    {
        $catalogRepo = Mockery::mock(CatalogRepository::class);
        $catalogService = Mockery::mock(CatalogService::class);
        $deliveryZoneRepo = Mockery::mock(DeliveryZoneRepository::class);
        $cartService = Mockery::mock(CartService::class);
        $cartRepo = Mockery::mock(CartRepository::class);
        $orderRepo = Mockery::mock(OrderRepository::class);
        $inventoryService = Mockery::mock(InventoryService::class);
        $orderService = Mockery::mock(OrderService::class);

        $cartService->shouldReceive('cartModel')->andReturn(null);
        $cartService->shouldReceive('linesForPayload')->andReturn([
            ['product_id' => 1, 'quantity' => 2, 'unit_price' => 500.0, 'line_total' => 1000.0],
        ]);

        $catalogService->shouldReceive('floatSetting')->with('store.shipping_fee')->andReturn(250.0);
        $catalogService->shouldReceive('floatSetting')->with('store.free_shipping_threshold')->andReturn(1000.0);
        $catalogService->shouldReceive('floatSetting')->with('store.tax_rate')->andReturn(15.0);
        $catalogService->shouldReceive('currency')->andReturn('ETB');
        $deliveryZoneRepo->shouldReceive('forCity')->with('')->andReturnNull();

        $service = new CheckoutService(
            $cartService,
            $catalogRepo,
            $catalogService,
            $deliveryZoneRepo,
            $cartRepo,
            $orderRepo,
            $inventoryService,
            $orderService,
        );

        $guest = null;
        $quote = $service->quote(null, $guest, ['items' => []]);

        $this->assertSame(1000.0, $quote['subtotal']);
        $this->assertSame(0.0, $quote['shipping']);
        $this->assertSame(150.0, $quote['tax']);
        $this->assertSame(1150.0, $quote['total']);
        $this->assertSame('ETB', $quote['currency']);
    }

    public function test_totals_charges_shipping_below_free_shipping_threshold(): void
    {
        $catalogRepo = Mockery::mock(CatalogRepository::class);
        $catalogService = Mockery::mock(CatalogService::class);
        $deliveryZoneRepo = Mockery::mock(DeliveryZoneRepository::class);
        $cartService = Mockery::mock(CartService::class);
        $cartRepo = Mockery::mock(CartRepository::class);
        $orderRepo = Mockery::mock(OrderRepository::class);
        $inventoryService = Mockery::mock(InventoryService::class);
        $orderService = Mockery::mock(OrderService::class);

        $cartService->shouldReceive('cartModel')->andReturn(null);
        $cartService->shouldReceive('linesForPayload')->andReturn([
            ['product_id' => 1, 'quantity' => 1, 'unit_price' => 400.0, 'line_total' => 400.0],
        ]);

        $catalogService->shouldReceive('floatSetting')->with('store.shipping_fee')->andReturn(250.0);
        $catalogService->shouldReceive('floatSetting')->with('store.free_shipping_threshold')->andReturn(1000.0);
        $catalogService->shouldReceive('floatSetting')->with('store.tax_rate')->andReturn(15.0);
        $catalogService->shouldReceive('currency')->andReturn('ETB');
        $deliveryZoneRepo->shouldReceive('forCity')->with('')->andReturnNull();

        $service = new CheckoutService(
            $cartService,
            $catalogRepo,
            $catalogService,
            $deliveryZoneRepo,
            $cartRepo,
            $orderRepo,
            $inventoryService,
            $orderService,
        );

        $guest = null;
        $quote = $service->quote(null, $guest, ['items' => []]);

        $this->assertSame(400.0, $quote['subtotal']);
        $this->assertSame(250.0, $quote['shipping']);
        $this->assertSame(60.0, $quote['tax']);
        $this->assertSame(710.0, $quote['total']);
    }
}
