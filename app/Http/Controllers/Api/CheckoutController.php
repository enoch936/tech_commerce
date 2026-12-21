<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CommerceException;
use App\Http\Requests\Api\CheckoutRequest;
use App\Http\Requests\Api\QuoteCheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Services\CheckoutService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class CheckoutController extends ApiController
{
    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly OrderService $orders,
    ) {}

    public function quote(QuoteCheckoutRequest $request): JsonResponse
    {
        try {
            $token = $this->guestToken($request);
            $data = $this->checkout->quote($this->userId($request), $token, $request->validated());

            return $this->withCartToken(response()->json($data), $token);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }

    public function order(CheckoutRequest $request): OrderResource|JsonResponse
    {
        try {
            $userId = $this->userId($request);
            $token = $this->guestToken($request);
            $idempotencyKey = trim((string) ($request->header('Idempotency-Key') ?? $request->header('X-Idempotency-Key') ?? ''));

            if ($idempotencyKey !== '' && strlen($idempotencyKey) <= 128) {
                $actor = $userId !== null ? 'u:'.$userId : 'g:'.($token ?? $request->ip());
                $cacheKey = 'checkout_idemp:'.hash('sha256', $actor.':'.$idempotencyKey);
                $existingOrderId = Cache::get($cacheKey);

                if (is_int($existingOrderId) && $existingOrderId > 0) {
                    $existing = $this->orders->findModel($existingOrderId, $userId);
                    $presented = $this->orders->present($existing);
                    $resource = new OrderResource($presented);

                    if ($userId === null && data_get($existing, 'user_id') === null) {
                        $resource->additional(['order_token' => $this->makeOrderToken($existingOrderId)]);
                    }

                    return $resource;
                }

                $lock = Cache::lock($cacheKey.':lock', 10);

                return $lock->block(5, function () use ($cacheKey, $userId, &$token, $request): JsonResponse {
                    $existingOrderId = Cache::get($cacheKey);

                    if (is_int($existingOrderId) && $existingOrderId > 0) {
                        $existing = $this->orders->findModel($existingOrderId, $userId);
                        $resource = new OrderResource($this->orders->present($existing));

                        if ($userId === null && data_get($existing, 'user_id') === null) {
                            $resource->additional(['order_token' => $this->makeOrderToken($existingOrderId)]);
                        }

                        return $resource->response()->setStatusCode(200);
                    }

                    $data = $this->checkout->placeOrder($userId, $token, $request->validated());
                    $orderId = (int) ($data['id'] ?? 0);

                    if ($orderId > 0) {
                        Cache::put($cacheKey, $orderId, now()->addHours(24));
                    }

                    $resource = new OrderResource($data);

                    if ($userId === null && $orderId > 0) {
                        $resource->additional(['order_token' => $this->makeOrderToken($orderId)]);
                    }

                    return $resource->response()->setStatusCode(201);
                });
            }

            $data = $this->checkout->placeOrder($userId, $token, $request->validated());
            $orderId = (int) ($data['id'] ?? 0);
            $resource = new OrderResource($data);

            if ($userId === null && $orderId > 0) {
                $resource->additional(['order_token' => $this->makeOrderToken($orderId)]);
            }

            return $resource->response()->setStatusCode(201);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }
}
