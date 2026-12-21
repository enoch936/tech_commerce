<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CommerceException;
use App\Http\Requests\Api\ConfirmPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends ApiController
{
    public function __construct(private readonly PaymentService $payments, private readonly OrderService $orders)
    {
    }

    public function confirm(int $order, ConfirmPaymentRequest $request): PaymentResource|JsonResponse
    {
        try {
            $model = $this->orders->findModel($order, $this->userId($request));
            $data = $this->payments->confirm($model, (string) data_get($request->validated(), 'gateway'), $request->validated());

            return new PaymentResource($data);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }
}
