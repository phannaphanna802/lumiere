<?php

namespace App\Support;

use App\Models\Coupon;
use Illuminate\Support\Collection;

/**
 * Immutable result of the server-side cart calculation.
 * Amounts are integer cents; use the *() helpers for DECIMAL strings.
 */
final class CartSummary
{
    public function __construct(
        public readonly Collection $items,
        public readonly int $subtotalCents,
        public readonly int $discountCents,
        public readonly int $shippingCents,
        public readonly ?Coupon $coupon = null,
        public readonly ?string $couponError = null,
        public readonly string $deliveryMethod = 'standard',
        public readonly int $freeShippingThresholdCents = 0,
    ) {
    }

    public function totalCents(): int
    {
        return max(0, $this->subtotalCents - $this->discountCents) + $this->shippingCents;
    }

    public function subtotal(): string
    {
        return Money::fromCents($this->subtotalCents);
    }

    public function discount(): string
    {
        return Money::fromCents($this->discountCents);
    }

    public function shipping(): string
    {
        return Money::fromCents($this->shippingCents);
    }

    public function total(): string
    {
        return Money::fromCents($this->totalCents());
    }

    public function itemCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    /** Amount still missing to unlock free standard delivery (0 when unlocked / disabled). */
    public function amountToFreeShippingCents(): int
    {
        if ($this->freeShippingThresholdCents <= 0) {
            return 0;
        }

        return max(0, $this->freeShippingThresholdCents - ($this->subtotalCents - $this->discountCents));
    }
}
