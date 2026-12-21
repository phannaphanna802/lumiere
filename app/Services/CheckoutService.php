<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\OrderPlaced;
use App\Exceptions\CheckoutException;
use App\Exceptions\CouponException;
use App\Exceptions\InsufficientStockException;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns a cart into an order.
 *
 * Everything happens in ONE database transaction: if any step fails
 * (out of stock, invalid coupon ...) nothing is written at all.
 */
class CheckoutService
{
    public function __construct(
        protected CartService $carts,
        protected InventoryService $inventory,
        protected CouponService $coupons,
        protected DeliveryService $delivery,
        protected SettingsService $settings,
        protected ActivityLogger $activity,
    ) {
    }

    /** @return array<int, PaymentMethod> payment methods enabled in Admin > Settings */
    public function enabledPaymentMethods(): array
    {
        return array_values(array_filter(
            PaymentMethod::cases(),
            fn (PaymentMethod $method) => $this->settings->bool($method->settingKey(), true)
        ));
    }

    /**
     * @param  array<string, mixed>  $data  validated checkout form data (no prices!)
     *
     * @throws CheckoutException|InsufficientStockException|CouponException
     */
    public function placeOrder(User $user, Cart $cart, array $data): Order
    {
        $method = PaymentMethod::from($data['payment_method']);

        if (! in_array($method, $this->enabledPaymentMethods(), true)) {
            throw new CheckoutException(__('The selected payment method is not available.'));
        }

        if (! $this->delivery->exists($data['delivery_method'])) {
            throw new CheckoutException(__('The selected delivery method is not available.'));
        }

        $order = DB::transaction(function () use ($user, $cart, $data, $method) {
            $cart->load(['items.product.images', 'items.variant']);

            if ($cart->items->isEmpty()) {
                throw new CheckoutException(__('Your bag is empty.'));
            }

            // 1) Build the order lines from DATABASE prices (price snapshot).
            $lines = [];
            $subtotal = 0;

            foreach ($cart->items as $item) {
                if (! $item->isPurchasable()) {
                    throw new CheckoutException(__(':product is no longer available.', ['product' => $item->product?->name ?? __('A product')]));
                }

                $unit = Money::toCents($item->unitPrice());
                $lineTotal = $unit * $item->quantity;
                $subtotal += $lineTotal;

                $lines[] = [
                    'item' => $item,
                    'attributes' => [
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'product_name' => $item->product->name,
                        'variant_name' => $item->variant?->name,
                        'sku' => $item->variant?->sku ?? $item->product->sku,
                        'image' => $item->product->primary_image?->path,
                        'unit_price' => Money::fromCents($unit),
                        'quantity' => $item->quantity,
                        'line_total' => Money::fromCents($lineTotal),
                    ],
                ];
            }

            // 2) Coupon: lock the row, validate again, compute the discount.
            $coupon = null;
            $discount = 0;

            if ($cart->coupon_id) {
                $coupon = Coupon::query()->lockForUpdate()->find($cart->coupon_id);

                if (! $coupon) {
                    throw new CouponException(__('The coupon in your bag is no longer available.'));
                }

                $this->coupons->validate($coupon, $subtotal, $user);
                $discount = $this->coupons->discountCents($coupon, $subtotal);
            }

            // 3) Delivery fee + grand total - all computed on the server.
            $shipping = $this->delivery->feeCents($data['delivery_method'], $subtotal - $discount);
            $total = $subtotal - $discount + $shipping;

            // 4) Order header with customer / address snapshot.
            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'payment_method' => $method,
                'payment_status' => PaymentStatus::Unpaid,
                'delivery_method' => $data['delivery_method'],
                'subtotal' => Money::fromCents($subtotal),
                'discount_total' => Money::fromCents($discount),
                'shipping_fee' => Money::fromCents($shipping),
                'total' => Money::fromCents($total),
                'currency' => (string) $this->settings->get('currency_code', 'USD'),
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'shipping_line1' => $data['shipping_line1'],
                'shipping_line2' => $data['shipping_line2'] ?? null,
                'shipping_city' => $data['shipping_city'],
                'shipping_state' => $data['shipping_state'] ?? null,
                'shipping_postal_code' => $data['shipping_postal_code'] ?? null,
                'shipping_country' => $data['shipping_country'],
                'customer_note' => $data['customer_note'] ?? null,
            ]);

            // 5) Lines + atomic stock decrement (throws when stock is short => full rollback).
            foreach ($lines as $line) {
                $order->items()->create($line['attributes']);

                $this->inventory->remove(
                    $line['item']->product,
                    $line['item']->variant,
                    $line['item']->quantity,
                    InventoryMovementType::Sale,
                    $order,
                    $user,
                    'Order '.$order->order_number,
                );

                Product::whereKey($line['item']->product_id)->increment('sales_count', $line['item']->quantity);
            }

            // 6) Payment record. It always starts as UNPAID - it only becomes
            //    paid after an admin (or a verified gateway callback) confirms it.
            $order->payments()->create([
                'method' => $method,
                'status' => PaymentStatus::Unpaid,
                'amount' => $order->total,
                'currency' => $order->currency,
            ]);

            // 7) Coupon redemption (unique per order).
            if ($coupon) {
                $this->coupons->redeem($coupon, $user, $order, $discount);
            }

            // 8) Empty the cart.
            $this->carts->clear($cart);

            $this->activity->log('order.placed', "Order {$order->order_number} placed (".money($order->total).')', $order, [], $user->id);

            return $order;
        });

        // Listeners (e-mails, admin notifications) run only after a successful commit.
        OrderPlaced::dispatch($order);

        return $order;
    }

    protected function generateOrderNumber(): string
    {
        do {
            $number = 'LM-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
