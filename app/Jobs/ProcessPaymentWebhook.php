<?php

namespace App\Jobs;

use App\Services\PaymentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Only dispatched after signature, timestamp, and raw body verification has passed.
 * Never queue unverified webhook payloads.
 */
class ProcessPaymentWebhook implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $gateway,
        public readonly array $verifiedPayload,
    ) {}

    public function handle(PaymentService $payments): void
    {
        $request = Request::create('/api/webhooks/'.$this->gateway, 'POST');
        $payments->handleWebhook($this->gateway, $request, $this->verifiedPayload);
    }
}
