<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayNotConfiguredException;
use Illuminate\Http\Request;

/**
 * Direct Telebirr H5 / C2B Open Platform adapter.
 *
 * Ethio Telecom distributes exact endpoint URLs, RSA signing rules, and merchant credentials
 * after onboarding at https://developer.ethiotelecom.et (App ID, Fabric App ID, App Secret,
 * Short Code, Merchant Private Key, and Telebirr Public Key).
 *
 * To avoid inventing unverified endpoints or simulating success, this adapter stays in a
 * non-configured state and refuses to charge or refund until verified portal credentials
 * and endpoint configuration are supplied by the shop owner. For immediate live Telebirr
 * acceptance, configure ChapaGateway (CHAPA_SECRET_KEY).
 */
final class TelebirrGateway extends AbstractPaymentGateway
{
    public function key(): string
    {
        return 'telebirr';
    }

    public function label(): string
    {
        return 'Telebirr (Direct)';
    }

    public function isConfigured(): bool
    {
        $cfg = (array) config('services.payments.gateways.telebirr', []);

        return (bool) ($cfg['enabled'] ?? false)
            && trim((string) ($cfg['base_url'] ?? '')) !== ''
            && trim((string) ($cfg['fabric_app_id'] ?? '')) !== ''
            && trim((string) ($cfg['app_secret'] ?? '')) !== ''
            && trim((string) ($cfg['merchant_app_id'] ?? '')) !== ''
            && trim((string) ($cfg['short_code'] ?? '')) !== ''
            && trim((string) ($cfg['private_key'] ?? '')) !== ''
            && trim((string) ($cfg['public_key'] ?? '')) !== '';
    }

    public function charge(array $payload): array
    {
        $this->requireConfigured('Direct Telebirr is not configured. Complete Ethio Telecom onboarding and set all Telebirr credentials, or pay via Chapa.');

        throw new PaymentGatewayNotConfiguredException(
            'Direct Telebirr requestCreateOrder payload mapping must be enabled against your assigned Ethio Telecom portal specification before charging.'
        );
    }

    public function verify(string $reference): array
    {
        $this->requireConfigured('Direct Telebirr is not configured.');

        throw new PaymentGatewayNotConfiguredException(
            'Direct Telebirr queryOrder mapping must be enabled against your assigned Ethio Telecom portal specification before verifying.'
        );
    }

    public function verifyWebhook(Request $request): array
    {
        $this->requireConfigured('Direct Telebirr webhook verification is not configured.');

        throw new PaymentGatewayNotConfiguredException(
            'Direct Telebirr RSA public-key notify verification must be configured with your assigned Telebirr public key.'
        );
    }

    public function refund(string $reference, float $amount, string $reason = ''): array
    {
        $this->requireConfigured('Direct Telebirr refunds are not configured.');

        throw new PaymentGatewayNotConfiguredException(
            'Direct Telebirr payment.refund mapping must be enabled against your assigned Ethio Telecom portal specification before refunding.'
        );
    }
}
