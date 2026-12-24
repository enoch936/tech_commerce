<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayException;

class PaymentGatewayManager
{
    private const GATEWAYS = [
        'sandbox' => SandboxGateway::class,
        'chapa' => ChapaGateway::class,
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

    /**
     * Public-safe list of gateways and whether each is configured.
     * Never exposes secrets, API keys, or internal URLs.
     *
     * @return list<array{key: string, label: string, configured: bool, hosted: bool, sandbox: bool}>
     */
    /**
     * Sandbox payments are available while the store runs without live gateway
     * credentials, or when explicitly enabled for staging/testing.
     */
    public function sandboxEnabled(): bool
    {
        $explicit = config('services.payments.sandbox_ui');

        if ($explicit === true) {
            return true;
        }

        if ($explicit === false) {
            return false;
        }

        if (strtolower((string) config('services.payments.default', 'sandbox')) !== 'sandbox') {
            return false;
        }

        foreach (['chapa', 'telebirr', 'cbebirr', 'card'] as $key) {
            if ($this->resolve($key)->isConfigured()) {
                return false;
            }
        }

        return true;
    }

    public function statuses(): array
    {
        $rows = [];

        foreach (array_keys(self::GATEWAYS) as $key) {
            if ($key === 'sandbox' && ! $this->sandboxEnabled()) {
                continue;
            }

            $gateway = $this->resolve($key);
            $rows[] = [
                'key' => $gateway->key(),
                'label' => $gateway->label(),
                'configured' => $gateway->isConfigured(),
                'hosted' => in_array($key, ['chapa', 'card', 'telebirr', 'cbebirr'], true),
                'sandbox' => $key === 'sandbox',
            ];
        }

        return $rows;
    }

    public function default(): PaymentGateway
    {
        $configured = strtolower((string) config('services.payments.default', 'sandbox'));

        if ($this->supports($configured) && ($configured !== 'sandbox' || $this->sandboxEnabled())) {
            return $this->resolve($configured);
        }

        return $this->resolve($this->sandboxEnabled() ? 'sandbox' : 'chapa');
    }
}
