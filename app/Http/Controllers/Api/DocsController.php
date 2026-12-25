<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;

class DocsController extends ApiController
{
    public function openapi(): JsonResponse
    {
        $path = base_path('public/docs/openapi.json');

        if (is_file($path)) {
            $contents = file_get_contents($path);
            $document = is_string($contents) ? json_decode($contents, true) : null;

            if (is_array($document)) {
                return response()->json($document);
            }
        }

        return response()->json($this->fallback());
    }

    private function fallback(): array
    {
        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'Easy Tech API',
                'version' => '1.0.0',
                'description' => 'Catalog, cart, checkout, order and payment endpoints.',
            ],
            'servers' => [
                ['url' => url('/api')],
            ],
            'paths' => [
                '/auth/register' => ['post' => ['summary' => 'Register a customer', 'responses' => ['201' => ['description' => 'Created']]]],
                '/auth/login' => ['post' => ['summary' => 'Issue a Sanctum token', 'responses' => ['200' => ['description' => 'OK']]]],
                '/auth/logout' => ['post' => ['summary' => 'Revoke the current token', 'responses' => ['200' => ['description' => 'OK']]]],
                '/auth/me' => ['get' => ['summary' => 'Current user', 'responses' => ['200' => ['description' => 'OK']]]],
                '/catalog/home' => ['get' => ['summary' => 'Homepage payload', 'responses' => ['200' => ['description' => 'OK']]]],
                '/catalog/products' => ['get' => ['summary' => 'Product listing', 'responses' => ['200' => ['description' => 'OK']]]],
                '/catalog/products/{product}' => ['get' => ['summary' => 'Product detail', 'responses' => ['200' => ['description' => 'OK'], '404' => ['description' => 'Not found']]]],
                '/catalog/categories' => ['get' => ['summary' => 'Categories', 'responses' => ['200' => ['description' => 'OK']]]],
                '/integration/v1/categories' => ['get' => ['summary' => 'Categories for a connected platform (catalog:read)', 'responses' => ['200' => ['description' => 'OK']]]],
                '/integration/v1/products' => [
                    'get' => ['summary' => 'List products with a catalog:read token', 'responses' => ['200' => ['description' => 'OK']]],
                    'post' => ['summary' => 'Create a product with a catalog:write token', 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/integration/v1/products/{product}' => [
                    'get' => ['summary' => 'Read one product with a catalog:read token', 'responses' => ['200' => ['description' => 'OK']]],
                    'patch' => ['summary' => 'Update a product with a catalog:write token', 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/cart' => ['get' => ['summary' => 'Cart', 'responses' => ['200' => ['description' => 'OK']]]],
                '/cart/items' => ['post' => ['summary' => 'Add cart item', 'responses' => ['201' => ['description' => 'Created']]]],
                '/cart/items/{cartItem}' => [
                    'patch' => ['summary' => 'Update cart item', 'responses' => ['200' => ['description' => 'OK']]],
                    'delete' => ['summary' => 'Remove cart item', 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/checkout/quote' => ['post' => ['summary' => 'Price quote from database prices', 'responses' => ['200' => ['description' => 'OK']]]],
                '/checkout/order' => ['post' => ['summary' => 'Place an order and reserve stock', 'responses' => ['201' => ['description' => 'Created']]]],
                '/orders' => ['get' => ['summary' => 'My orders', 'responses' => ['200' => ['description' => 'OK']]]],
                '/orders/{order}' => ['get' => ['summary' => 'Order detail', 'responses' => ['200' => ['description' => 'OK']]]],
                '/orders/{order}/cancel' => ['post' => ['summary' => 'Cancel an order', 'responses' => ['200' => ['description' => 'OK']]]],
                '/payments/{order}/confirm' => ['post' => ['summary' => 'Confirm a payment', 'responses' => ['200' => ['description' => 'OK']]]],
                '/webhooks/{gateway}' => ['post' => ['summary' => 'Gateway webhook', 'responses' => ['202' => ['description' => 'Accepted']]]],
                '/docs/openapi' => ['get' => ['summary' => 'This document', 'responses' => ['200' => ['description' => 'OK']]]],
            ],
        ];
    }
}
