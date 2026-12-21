<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public static function for(string $productName, int $available): self
    {
        return new self($available > 0
            ? __('Only :available unit(s) of ":product" are available.', ['available' => $available, 'product' => $productName])
            : __(':product is out of stock.', ['product' => $productName]));
    }
}
