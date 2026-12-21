<?php

namespace App\Exceptions;

use App\Enums\OrderStatus;
use RuntimeException;

class InvalidOrderTransitionException extends RuntimeException
{
    public static function between(OrderStatus $from, OrderStatus $to): self
    {
        return new self(__('An order cannot move from ":from" to ":to".', [
            'from' => __($from->label()),
            'to' => __($to->label()),
        ]));
    }
}
