<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CommerceException;
use App\Http\Requests\Api\TrackOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends ApiController
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return OrderResource::collection(
            $this->orders->forUser((int) data_get($request->user(), 'id', 0), (int) $request->query('per_page', 10))
        );
    }

    public function show(int $order, Request $request): OrderResource|JsonResponse
    {
        try {
            return new OrderResource($this->orders->findForUser((int) data_get($request->user(), 'id', 0), $order));
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }

    public function cancel(int $order, Request $request): OrderResource|JsonResponse
    {
        try {
            return new OrderResource($this->orders->cancel((int) data_get($request->user(), 'id', 0), $order));
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }

    public function track(TrackOrderRequest $request): OrderResource|JsonResponse
    {
        try {
            $data = $request->validated();

            return new OrderResource($this->orders->track($data['order_number'], $data['email']));
        } catch (CommerceException $exception) {
            return $this->error($exception);
        }
    }
}
