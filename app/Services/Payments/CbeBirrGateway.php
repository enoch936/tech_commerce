<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayNotConfiguredException;
use Illuminate\Http\Request;

/**
 * Direct CBE Birr merchant adapter.
 *
 * Commercial Bank of Ethiopia does not publish a public self-serve REST API specification;
 * direct merchant API documentation and endpoints are issued under NDA after branch/corporate
 * onboarding. This adapter honestly refuses to charge, verify, or refund instead of simulating
 * payment success. For immediate live CBE Birr acceptance, use ChapaGateway.
 */
final class CbeBirrGateway extends AbstractPaymentGateway
{
    public function key(): string
    {
        return 'cbebirr';
    }

    public function label(): string
    {
        return 'CBE Birr (Direct)';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function charge(array $payload): array
    {
        throw new PaymentGatewayNotConfiguredException(
            'Direct CBE Birr is not configured because CBE does not provide a public merchant API. Obtain NDA documentation from CBE or pay via Chapa.'
        );
    }

    public function verify(string $reference): array
    {
        throw new PaymentGatewayNotConfiguredException('Direct CBE Birr verification is not configured.');
    }

    public function verifyWebhook(Request $request): array
    {
        throw new PaymentGatewayNotConfiguredException('Direct CBE Birr webhook verification is not configured.');
    }

    public function refund(string $reference, float $amount, string $reason = ''): array
    {
        throw new PaymentGatewayNotConfiguredException('Direct CBE Birr refunds are not configured.');
    }
}
