<?php

namespace App\Services\Payments;

use Illuminate\Http\Request;

interface PaymentGateway
{
    public function key(): string;

    public function label(): string;

    public function isConfigured(): bool;

    public function charge(array $payload): array;

    public function verify(string $reference): array;

    public function verifyWebhook(Request $request): array;

    public function refund(string $reference, float $amount, string $reason = ''): array;
}
