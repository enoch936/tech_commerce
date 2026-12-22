<?php

namespace App\Support;

use App\Enums\OrderStatus;

final class OrderStateMachine
{
    /** @var array<string, list<string>> */
    private const TRANSITIONS = [
        'pending' => ['paid', 'failed', 'cancelled', 'processing'],
        'failed' => ['pending', 'paid', 'cancelled'],
        'paid' => ['processing', 'shipped', 'delivered', 'refunded', 'cancelled'],
        'processing' => ['shipped', 'delivered', 'refunded', 'cancelled'],
        'shipped' => ['delivered', 'refunded'],
        'delivered' => ['refunded'],
        'cancelled' => [],
        'refunded' => [],
    ];

    public static function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        if ($from === $to) {
            return true;
        }

        return in_array($to->value, self::TRANSITIONS[$from->value], true);
    }

    /**
     * @return list<OrderStatus>
     */
    public static function allowedNext(OrderStatus $from): array
    {
        $next = [];

        foreach (self::TRANSITIONS[$from->value] as $value) {
            $next[] = OrderStatus::from($value);
        }

        return $next;
    }
}
