<?php

namespace App\Services;

use App\Enums\CouponType;
use App\Exceptions\CouponException;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;

class CouponService
{
    public function findByCode(string $code): ?Coupon
    {
        return Coupon::query()->where('code', mb_strtoupper(trim($code)))->first();
    }

    /**
     * Check every coupon rule. Called when the coupon is applied to the
     * cart AND again inside the checkout transaction.
     *
     * @throws CouponException
     */
    public function validate(Coupon $coupon, int $subtotalCents, ?User $user = null): void
    {
        if (! $coupon->is_active) {
            throw new CouponException(__('This coupon is not active.'));
        }

        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            throw new CouponException(__('This coupon is not valid yet.'));
        }

        if ($coupon->is_expired) {
            throw new CouponException(__('This coupon has expired.'));
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw new CouponException(__('This coupon has reached its usage limit.'));
        }

        $minimum = Money::toCents($coupon->min_order_amount);
        if ($subtotalCents < $minimum) {
            throw new CouponException(__('This coupon requires a minimum order of :amount.', ['amount' => money($coupon->min_order_amount)]));
        }

        if ($user && $this->timesUsedBy($coupon, $user) >= $coupon->usage_limit_per_user) {
            throw new CouponException(__('You have already used this coupon.'));
        }
    }

    public function timesUsedBy(Coupon $coupon, User $user): int
    {
        return CouponUsage::query()->where('coupon_id', $coupon->id)->where('user_id', $user->id)->count();
    }

    /** Discount in cents - never more than the subtotal. */
    public function discountCents(Coupon $coupon, int $subtotalCents): int
    {
        $discount = $coupon->type === CouponType::Percent
            ? Money::percentOf($subtotalCents, $coupon->value)
            : Money::toCents($coupon->value);

        if ($coupon->max_discount_amount !== null) {
            $discount = min($discount, Money::toCents($coupon->max_discount_amount));
        }

        return max(0, min($discount, $subtotalCents));
    }

    /**
     * Record the redemption. MUST run inside the checkout transaction with
     * the coupon row locked (lockForUpdate) so limits cannot be bypassed by
     * two simultaneous orders.
     */
    public function redeem(Coupon $coupon, User $user, Order $order, int $discountCents): CouponUsage
    {
        $usage = CouponUsage::create([
            'coupon_id' => $coupon->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'discount_amount' => Money::fromCents($discountCents),
        ]);

        $coupon->increment('used_count');

        return $usage;
    }

    /** Give the redemption back when an order is cancelled. */
    public function release(Order $order): void
    {
        $usage = CouponUsage::query()->where('order_id', $order->id)->first();

        if (! $usage) {
            return;
        }

        Coupon::withTrashed()->whereKey($usage->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
        $usage->delete();
    }
}
