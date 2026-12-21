<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CommerceException;
use App\Http\Requests\Api\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends ApiController
{
    public function __construct(private readonly CheckoutService $checkout)
    {
    }

    public function quote(CheckoutRequest $request): JsonResponse
    {
        try {
            $token = $this->guestToken($request);
            $data = $this->checkout->quote($this->userId($request), $token, $request->validated());

            return response()->json($data);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }

    public function order(CheckoutRequest $request): OrderResource|JsonResponse
    {
        try {
            $token = $this->guestToken($request);
            $data = $this->checkout->placeOrder($this->userId($request), $token, $request->validated());

            return new OrderResource($data);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }
}
