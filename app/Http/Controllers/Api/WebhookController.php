<?php

namespace App\Http\Controllers\Api;

use App\Jobs\ProcessPaymentWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends ApiController
{
    public function handle(string $gateway, Request $request): JsonResponse
    {
        ProcessPaymentWebhook::dispatch(
            $gateway,
            $request->all(),
            (string) ($request->header('X-Payment-Signature') ?? $request->header('X-Signature') ?? ''),
            (string) $request->header('X-Payment-Timestamp', ''),
            $request->getContent(),
        );

        return response()->json([
            'status' => 'queued',
            'gateway' => $gateway,
        ], 202);
    }
}
