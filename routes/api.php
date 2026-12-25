<?php

use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\DocsController;
use App\Http\Controllers\Api\IntegrationProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\StorefrontController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('api.auth.register');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('api.auth.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    Route::post('/auth/refresh', [AuthController::class, 'refresh'])->name('api.auth.refresh');
    Route::get('/auth/me', [AuthController::class, 'me'])->name('api.auth.me');
});

Route::middleware('throttle:search')->group(function (): void {
    Route::get('/catalog/home', [CatalogController::class, 'home'])->name('api.catalog.home');
    Route::get('/catalog/products', [CatalogController::class, 'products'])->name('api.catalog.products');
    Route::get('/catalog/products/{product:slug}', [CatalogController::class, 'show'])->name('api.catalog.products.show');
    Route::get('/catalog/categories', [CatalogController::class, 'categories'])->name('api.catalog.categories');
    Route::get('/storefront/bootstrap', [StorefrontController::class, 'bootstrap'])->name('api.storefront.bootstrap');
    Route::get('/storefront/wishlist', [StorefrontController::class, 'wishlist'])->name('api.storefront.wishlist');
    Route::get('/storefront/recent', [StorefrontController::class, 'recent'])->name('api.storefront.recent');
    Route::get('/storefront/products/{product}', [StorefrontController::class, 'product'])->name('api.storefront.products.show');
Route::get('/storefront/products/{product}/reviews', [StorefrontController::class, 'productReviews'])->name('api.storefront.reviews.index');
});

Route::middleware('throttle:cart')->group(function (): void {
    Route::post('/storefront/wishlist/toggle', [StorefrontController::class, 'toggleWishlist'])->name('api.storefront.wishlist.toggle');
    Route::post('/storefront/recent', [StorefrontController::class, 'recordView'])->name('api.storefront.recent.store');
    Route::post('/storefront/service-requests', [StorefrontController::class, 'serviceRequest'])->middleware('throttle:contact')->name('api.storefront.service-requests.store');
    Route::post('/storefront/reviews', [StorefrontController::class, 'review'])->name('api.storefront.reviews.store');
    Route::post('/storefront/products/{product}/customer-photo', [StorefrontController::class, 'uploadCustomerPhoto'])->name('api.storefront.customer-photo.store');
});

Route::prefix('/integration/v1')->middleware(['auth:sanctum', 'integration.token', 'throttle:60,1'])->group(function (): void {
    Route::get('/categories', [IntegrationProductController::class, 'categories'])->middleware('abilities:catalog:read')->name('api.integration.categories.index');
    Route::get('/products', [IntegrationProductController::class, 'index'])->middleware('abilities:catalog:read')->name('api.integration.products.index');
    Route::get('/products/{product}', [IntegrationProductController::class, 'show'])->middleware('abilities:catalog:read')->name('api.integration.products.show');
    Route::post('/products', [IntegrationProductController::class, 'store'])->middleware('abilities:catalog:write')->name('api.integration.products.store');
    Route::patch('/products/{product}', [IntegrationProductController::class, 'update'])->middleware('abilities:catalog:write')->name('api.integration.products.update');
});

Route::middleware('throttle:cart')->group(function (): void {
    Route::get('/cart', [CartController::class, 'index'])->name('api.cart.index');
    Route::post('/cart/items', [CartController::class, 'store'])->name('api.cart.items.store');
    Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->whereNumber('cartItem')->name('api.cart.items.update');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->whereNumber('cartItem')->name('api.cart.items.destroy');
});

Route::middleware('throttle:checkout')->group(function (): void {
    Route::post('/checkout/quote', [CheckoutController::class, 'quote'])->name('api.checkout.quote');
    Route::post('/checkout/order', [CheckoutController::class, 'order'])->name('api.checkout.order');
});

Route::get('/payments/gateways', [PaymentController::class, 'gateways'])->name('api.payments.gateways');
Route::post('/orders/track', [OrderController::class, 'track'])->middleware('throttle:order-track')->name('api.orders.track');

Route::middleware('throttle:payment-confirm')->group(function (): void {
    Route::post('/payments/{order}/confirm', [PaymentController::class, 'confirm'])->whereNumber('order')->name('api.payments.confirm');
    Route::post('/payments/{order}/verify', [PaymentController::class, 'verify'])->whereNumber('order')->name('api.payments.verify');
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('api.orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('api.orders.cancel');
});

Route::post('/webhooks/{gateway}', [WebhookController::class, 'handle'])->middleware('throttle:webhooks')->name('api.webhooks.handle');
Route::get('/docs/openapi', [DocsController::class, 'openapi'])->name('api.docs.openapi');

