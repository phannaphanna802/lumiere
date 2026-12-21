<?php

namespace App\Services;

use App\Exceptions\CouponException;
use App\Exceptions\InsufficientStockException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\CartSummary;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Shopping cart logic.
 *
 *  - Signed-in customers: one cart row per user (carts.user_id) => the cart
 *    is persistent across devices and sessions.
 *  - Guests: a cart identified by a random token kept in the session.
 *    It is merged into the user cart at login (MergeGuestCartOnLogin).
 *
 * Prices are ALWAYS re-read from the database. Nothing sent by the browser
 * except product id / variant id / quantity is used.
 */
class CartService
{
    public const SESSION_KEY = 'cart_token';

    public function __construct(
        protected CouponService $coupons,
        protected DeliveryService $delivery,
    ) {
    }

    /* ---------------------------------------------------------------- Resolving the cart */

    public function current(bool $create = false): ?Cart
    {
        if ($user = Auth::user()) {
            return $create
                ? Cart::firstOrCreate(['user_id' => $user->id])
                : Cart::where('user_id', $user->id)->first();
        }

        $token = session(self::SESSION_KEY);

        if ($token && $cart = Cart::where('session_token', $token)->whereNull('user_id')->first()) {
            return $cart;
        }

        if (! $create) {
            return null;
        }

        $token = Str::random(48);
        session([self::SESSION_KEY => $token]);

        return Cart::create(['session_token' => $token]);
    }

    public function currentOrCreate(): Cart
    {
        return $this->current(create: true);
    }

    public function withItems(?Cart $cart): ?Cart
    {
        return $cart?->load(['items.product.images', 'items.product.variants', 'items.variant', 'coupon']);
    }

    public function count(): int
    {
        $cart = $this->current();

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    /* ---------------------------------------------------------------- Mutations */

    /**
     * @throws InsufficientStockException|InvalidArgumentException
     */
    public function add(Product $product, ?ProductVariant $variant, int $quantity = 1): CartItem
    {
        $quantity = max(1, $quantity);

        if ($product->status->value !== 'active') {
            throw new InvalidArgumentException(__('This product is not available.'));
        }

        if ($variant && ($variant->product_id !== $product->id || ! $variant->is_active)) {
            throw new InvalidArgumentException(__('This option is not available.'));
        }

        if (! $variant && $product->hasVariants()) {
            throw new InvalidArgumentException(__('Please choose a size.'));
        }

        $cart = $this->currentOrCreate();

        $item = $cart->items()
            ->where('product_id', $product->id)
            ->where('product_variant_id', $variant?->id)
            ->first();

        $wanted = ($item?->quantity ?? 0) + $quantity;
        $wanted = min($wanted, (int) config('shop.max_quantity_per_item'));
        $available = (int) ($variant ? $variant->stock : $product->stock);

        if ($available < 1 || $wanted > $available) {
            throw InsufficientStockException::for($product->name, $available);
        }

        if ($item) {
            $item->update(['quantity' => $wanted]);
        } else {
            $item = $cart->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $wanted,
            ]);
        }

        $cart->touch();

        return $item;
    }

    /**
     * @throws InsufficientStockException
     */
    public function updateQuantity(CartItem $item, int $quantity): void
    {
        if ($quantity < 1) {
            $this->remove($item);

            return;
        }

        $item->loadMissing(['product', 'variant']);
        $quantity = min($quantity, (int) config('shop.max_quantity_per_item'));

        if ($quantity > $item->availableStock()) {
            throw InsufficientStockException::for($item->product->name, $item->availableStock());
        }

        $item->update(['quantity' => $quantity]);
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update(['coupon_id' => null]);
    }

    /** Does this line belong to the visitor's own cart? (IDOR protection) */
    public function owns(CartItem $item): bool
    {
        $cart = $this->current();

        return $cart !== null && $item->cart_id === $cart->id;
    }

    /**
     * Drop lines that can no longer be bought and clamp quantities to stock.
     *
     * @return array<int, string> human readable notices
     */
    public function sanitize(Cart $cart): array
    {
        $notices = [];
        $this->withItems($cart);

        foreach ($cart->items as $item) {
            if (! $item->isPurchasable() || $item->availableStock() < 1) {
                $notices[] = __(':product is no longer available and was removed from your bag.', ['product' => $item->product?->name ?? __('A product')]);
                $item->delete();

                continue;
            }

            if ($item->quantity > $item->availableStock()) {
                $item->update(['quantity' => $item->availableStock()]);
                $notices[] = __('Only :available unit(s) of :product are left - your bag was updated.', [
                    'available' => $item->availableStock(),
                    'product' => $item->product->name,
                ]);
            }
        }

        if ($notices) {
            $cart->unsetRelation('items');
            $this->withItems($cart);
        }

        return $notices;
    }

    /* ---------------------------------------------------------------- Coupons */

    /**
     * @throws CouponException
     */
    public function applyCoupon(Cart $cart, string $code, ?User $user = null): void
    {
        $coupon = $this->coupons->findByCode($code);

        if (! $coupon) {
            throw new CouponException('This coupon code does not exist.');
        }

        $this->withItems($cart);
        $this->coupons->validate($coupon, $this->subtotalCents($cart), $user);

        $cart->update(['coupon_id' => $coupon->id]);
        $cart->setRelation('coupon', $coupon);
    }

    public function removeCoupon(Cart $cart): void
    {
        $cart->update(['coupon_id' => null]);
        $cart->unsetRelation('coupon');
    }

    /* ---------------------------------------------------------------- Totals */

    public function subtotalCents(Cart $cart): int
    {
        return (int) $cart->items->filter->isPurchasable()->sum(fn (CartItem $item) => $item->lineTotalCents());
    }

    /**
     * The single source of truth for cart money. Used by the cart page,
     * the checkout page and (re-computed again) by CheckoutService.
     */
    public function summarize(?Cart $cart, string $deliveryMethod = 'standard', ?User $user = null): CartSummary
    {
        if (! $cart) {
            return new CartSummary(collect(), 0, 0, 0);
        }

        $this->withItems($cart);

        $items = $cart->items->filter->isPurchasable()->values();
        $subtotal = $this->subtotalCents($cart);
        $discount = 0;
        $coupon = $cart->coupon;
        $couponError = null;

        if ($coupon) {
            try {
                $this->coupons->validate($coupon, $subtotal, $user);
                $discount = $this->coupons->discountCents($coupon, $subtotal);
            } catch (CouponException $e) {
                $couponError = $e->getMessage();
                $coupon = null;
            }
        }

        $deliveryMethod = $this->delivery->exists($deliveryMethod) ? $deliveryMethod : 'standard';
        $shipping = $items->isEmpty() ? 0 : $this->delivery->feeCents($deliveryMethod, $subtotal - $discount);

        return new CartSummary(
            $items, $subtotal, $discount, $shipping, $coupon, $couponError,
            $deliveryMethod, $this->delivery->freeShippingThresholdCents(),
        );
    }

    /* ---------------------------------------------------------------- Guest => user merge */

    public function mergeGuestCart(User $user, ?string $token): void
    {
        if (! $token) {
            return;
        }

        $guest = Cart::where('session_token', $token)->whereNull('user_id')->with('items.product', 'items.variant')->first();

        if (! $guest) {
            return;
        }

        DB::transaction(function () use ($guest, $user) {
            $cart = Cart::firstOrCreate(['user_id' => $user->id]);

            foreach ($guest->items as $guestItem) {
                $existing = $cart->items()
                    ->where('product_id', $guestItem->product_id)
                    ->where('product_variant_id', $guestItem->product_variant_id)
                    ->first();

                $quantity = min(
                    ($existing?->quantity ?? 0) + $guestItem->quantity,
                    max(1, $guestItem->availableStock()),
                    (int) config('shop.max_quantity_per_item'),
                );

                $existing
                    ? $existing->update(['quantity' => $quantity])
                    : $cart->items()->create([
                        'product_id' => $guestItem->product_id,
                        'product_variant_id' => $guestItem->product_variant_id,
                        'quantity' => $quantity,
                    ]);
            }

            if (! $cart->coupon_id && $guest->coupon_id) {
                $cart->update(['coupon_id' => $guest->coupon_id]);
            }

            $guest->delete();
        });

        session()->forget(self::SESSION_KEY);
    }
}
