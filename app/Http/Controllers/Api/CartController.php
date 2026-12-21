<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CommerceException;
use App\Http\Requests\Api\StoreCartItemRequest;
use App\Http\Requests\Api\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends ApiController
{
    public function index(Request $request, CartService $cart): JsonResponse
    {
        try {
            $token = $this->guestToken($request);
            $data = $cart->cartData($this->userId($request), $token);

            return $this->withCartToken(response()->json(new CartResource($data)), $token);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }

    public function store(StoreCartItemRequest $request, CartService $cart): JsonResponse
    {
        try {
            $token = $this->guestToken($request);
            $data = $cart->addItem($this->userId($request), $token, $request->validated());

            return $this->withCartToken(response()->json(new CartResource($data), 201), $token);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }

    public function update(int $cartItem, UpdateCartItemRequest $request, CartService $cart): JsonResponse
    {
        try {
            $token = $this->guestToken($request);
            $data = $cart->updateItem($this->userId($request), $token, $cartItem, $request->validated());

            return $this->withCartToken(response()->json(new CartResource($data)), $token);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }

    public function destroy(int $cartItem, Request $request, CartService $cart): JsonResponse
    {
        try {
            $token = $this->guestToken($request);
            $data = $cart->removeItem($this->userId($request), $token, $cartItem);

            return $this->withCartToken(response()->json(new CartResource($data)), $token);
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }
}
