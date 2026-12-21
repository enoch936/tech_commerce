<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PaymentAmountMismatchException;
use App\Exceptions\PaymentException;
use App\Exceptions\PaymentGatewayNotConfiguredException;
use App\Services\AuditLogger;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends ApiController
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly PaymentService $payments,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Strictly verifies gateway validity, HMAC/provider signature, timestamp window,
     * and raw request body BEFORE processing or queueing anything.
     */
    public function handle(string $gateway, Request $request): JsonResponse
    {
        $gatewayKey = strtolower(trim($gateway));

        if (! $this->gateways->supports($gatewayKey)) {
            $this->audit->record('webhook_unknown_gateway', null, null, [
                'gateway' => substr($gatewayKey, 0, 50),
            ]);

            return response()->json(['message' => 'Unknown payment gateway.'], 404);
        }

        $adapter = $this->gateways->resolve($gatewayKey);

        try {
            $verifiedPayload = $adapter->verifyWebhook($request);
        } catch (PaymentGatewayNotConfiguredException $exception) {
            $this->audit->record('webhook_gateway_not_configured', null, null, [
                'gateway' => $gatewayKey,
            ]);

            return response()->json([
                'message' => $exception->getMessage(),
                'error' => $exception->errorCode(),
            ], 503);
        } catch (PaymentException $exception) {
            $this->audit->record('webhook_verification_failed', null, null, [
                'gateway' => $gatewayKey,
                'reason' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Invalid webhook signature or timestamp.',
                'error' => 'invalid_webhook_signature',
            ], 401);
        }

        try {
            $result = $this->payments->handleWebhook($gatewayKey, $request, $verifiedPayload);
        } catch (PaymentAmountMismatchException $exception) {
            $this->audit->record('payment_amount_mismatch', null, null, [
                'gateway' => $gatewayKey,
                'reference' => data_get($verifiedPayload, 'reference'),
            ]);

            return $this->error($exception);
        } catch (PaymentException $exception) {
            $status = $exception->getCode() === 404 ? 404 : $exception->status();

            return response()->json([
                'message' => $exception->getMessage(),
                'error' => $exception->errorCode(),
            ], $status);
        }

        $isDuplicate = (bool) ($result['duplicate'] ?? false);

        return response()->json([
            'status' => $isDuplicate ? 'duplicate' : 'processed',
            'gateway' => $gatewayKey,
            'reference' => $result['reference'] ?? null,
        ], 200);
    }
}
