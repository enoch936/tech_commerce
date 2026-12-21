<?php

namespace App\Services\Payments;

use Illuminate\Http\Request;

interface PaymentGateway
{
    public function charge(array $payload): array;

    public function verifyWebhook(Request $request): array;

    public function refund(string $reference, float $amount): array;
}
