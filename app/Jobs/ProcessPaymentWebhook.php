<?php

namespace App\Jobs;

use App\Services\PaymentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessPaymentWebhook implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $gateway,
        public readonly array $payload = [],
        public readonly string $signature = '',
        public readonly string $timestamp = '',
        public readonly string $rawBody = '',
    ) {
    }

    public function handle(PaymentService $payments): void
    {
        $path = '/api/webhooks/'.$this->gateway;
        $body = $this->rawBody !== '' ? $this->rawBody : json_encode($this->payload);
        $server = [
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => $path,
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $this->signature,
            'HTTP_X_PAYMENT_TIMESTAMP' => $this->timestamp,
        ];

        $request = Request::create($path, 'POST', [], [], [], $server, $body);

        $payments->handleWebhook($this->gateway, $request);
    }
}
