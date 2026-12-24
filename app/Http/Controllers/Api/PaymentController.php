<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CommerceException;
use App\Http\Requests\Api\ConfirmPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends ApiController
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly OrderService $orders,
        private readonly PaymentGatewayManager $gateways,
    ) {}

    public function gateways(): JsonResponse
    {
        return response()->json([
            'data' => $this->gateways->statuses(),
        ]);
    }

    public function confirm(int $order, ConfirmPaymentRequest $request): PaymentResource|JsonResponse
    {
        try {
            $model = $this->resolveAuthorizedOrder($order, $request);

            if ($model instanceof JsonResponse) {
                return $model;
            }

            $validated = $request->validated();

            $requestedGateway = strtolower((string) data_get($validated, 'gateway', ''));
            if (! $this->gateways->sandboxEnabled() || $requestedGateway !== 'sandbox') {
                unset($validated['simulate_failure']);
            }

            $data = $this->payments->confirm($model, (string) data_get($validated, 'gateway'), $validated);

            return new PaymentResource($data);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }

    public function verify(int $order, Request $request): PaymentResource|JsonResponse
    {
        try {
            $model = $this->resolveAuthorizedOrder($order, $request);

            if ($model instanceof JsonResponse) {
                return $model;
            }

            $gateway = $request->input('gateway');
            $reference = $request->input('reference');
            $data = $this->payments->verifyOrderPayment(
                $model,
                is_string($gateway) && $gateway !== '' ? $gateway : null,
                is_string($reference) && $reference !== '' ? $reference : null,
            );

            return new PaymentResource($data);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }

    private function resolveAuthorizedOrder(int $order, Request $request): Order|JsonResponse
    {
        $userId = $this->userId($request);

        if ($userId !== null) {
            return $this->orders->findModel($order, $userId);
        }

        $orderToken = $request->header('X-Order-Token');

        if (! $this->verifyOrderToken($orderToken, $order)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $model = $this->orders->findModel($order);

        if (data_get($model, 'user_id') !== null) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        return $model;
    }
}
