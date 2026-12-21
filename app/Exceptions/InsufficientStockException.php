<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public static function for(string $productName, int $available): self
    {
        return new self($available > 0
            ? "Only {$available} unit(s) of \"{$productName}\" are available."
            : "\"{$productName}\" is out of stock.");
    }
}
