<?php

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\DocsController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register'])->name('api.auth.register');
Route::post('/auth/login', [AuthController::class, 'login'])->name('api.auth.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    Route::get('/auth/me', [AuthController::class, 'me'])->name('api.auth.me');
});

Route::get('/catalog/home', [CatalogController::class, 'home'])->name('api.catalog.home');
Route::get('/catalog/products', [CatalogController::class, 'products'])->name('api.catalog.products');
Route::get('/catalog/products/{product:slug}', [CatalogController::class, 'show'])->name('api.catalog.products.show');
Route::get('/catalog/categories', [CatalogController::class, 'categories'])->name('api.catalog.categories');

Route::get('/cart', [CartController::class, 'index'])->name('api.cart.index');
Route::post('/cart/items', [CartController::class, 'store'])->name('api.cart.items.store');
Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->whereNumber('cartItem')->name('api.cart.items.update');
Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->whereNumber('cartItem')->name('api.cart.items.destroy');

Route::post('/checkout/quote', [CheckoutController::class, 'quote'])->name('api.checkout.quote');
Route::post('/checkout/order', [CheckoutController::class, 'order'])->name('api.checkout.order');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('api.orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('api.orders.cancel');
    Route::post('/payments/{order}/confirm', [PaymentController::class, 'confirm'])->whereNumber('order')->name('api.payments.confirm');
});

Route::post('/webhooks/{gateway}', [WebhookController::class, 'handle'])->name('api.webhooks.handle');
Route::get('/docs/openapi', [DocsController::class, 'openapi'])->name('api.docs.openapi');
