<?php

namespace App\Listeners;

use App\Events\PaymentConfirmed;
use App\Repositories\CartRepository;

class ClearCartOnPaymentConfirmed
{
    public function __construct(private readonly CartRepository $carts) {}

    public function handle(PaymentConfirmed $event): void
    {
        $cartId = data_get($event->order, 'cart_id');

        if ($cartId !== null) {
            $this->carts->clearItems((int) $cartId);
        }
    }
}
