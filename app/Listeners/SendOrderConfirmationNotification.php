<?php

namespace App\Listeners;

use App\Events\PaymentConfirmed;
use App\Jobs\SendOrderConfirmation;

class SendOrderConfirmationNotification
{
    public function handle(PaymentConfirmed $event): void
    {
        SendOrderConfirmation::dispatch($event->order);
    }
}
