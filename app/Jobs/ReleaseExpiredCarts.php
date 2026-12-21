<?php

namespace App\Jobs;

use App\Repositories\CartRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReleaseExpiredCarts implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly int $minutes = 60)
    {
    }

    public function handle(CartRepository $carts): void
    {
        foreach ($carts->expiredCarts($this->minutes) as $cart) {
            $carts->deleteCart($cart);
        }
    }
}
