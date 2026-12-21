<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayException;

class PaymentGatewayManager
{
    private const GATEWAYS = [
        'sandbox' => SandboxGateway::class,
        'telebirr' => TelebirrGateway::class,
        'cbebirr' => CbeBirrGateway::class,
        'card' => CardGateway::class,
    ];

    public function resolve(string $key): PaymentGateway
    {
        $gateway = self::GATEWAYS[strtolower($key)] ?? null;

        if (! $gateway) {
            throw new PaymentGatewayException('Unsupported payment gateway ['.$key.'].');
        }

        return app($gateway);
    }

    public function supports(string $key): bool
    {
        return isset(self::GATEWAYS[strtolower($key)]);
    }

    public function keys(): array
    {
        return array_keys(self::GATEWAYS);
    }

    public function default(): PaymentGateway
    {
        return $this->resolve('sandbox');
    }
}
