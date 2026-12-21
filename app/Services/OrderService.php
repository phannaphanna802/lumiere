<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusChanged;
use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Order life-cycle (state machine defined in App\Enums\OrderStatus).
 */
class OrderService
{
    public function __construct(
        protected InventoryService $inventory,
        protected CouponService $coupons,
        protected PaymentService $payments,
        protected ActivityLogger $activity,
    ) {
    }

    /**
     * @throws InvalidOrderTransitionException
     */
    public function transition(Order $order, OrderStatus $to, ?User $actor = null, ?string $note = null): Order
    {
        $from = null;

        DB::transaction(function () use ($order, $to, $actor, $note, &$from) {
            // Lock the order so two admins cannot process it at the same time.
            $locked = Order::query()->lockForUpdate()->with(['items.product', 'items.variant'])->findOrFail($order->id);
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw InvalidOrderTransitionException::between($from, $to);
            }

            if ($to === OrderStatus::Refunded && $locked->payment_status !== PaymentStatus::Paid) {
                throw new InvalidOrderTransitionException(__('Only a paid order can be refunded.'));
            }

            $locked->status = $to;

            if ($column = $to->timestampColumn()) {
                $locked->{$column} = now();
            }

            if ($note) {
                $locked->admin_note = trim(($locked->admin_note ? $locked->admin_note."\n" : '').now()->format('Y-m-d H:i').' - '.$note);
            }

            $locked->save();

            match ($to) {
                OrderStatus::Cancelled => $this->restock($locked, InventoryMovementType::Cancellation, $actor, releaseCoupon: true),
                OrderStatus::Returned => $this->restock($locked, InventoryMovementType::Return, $actor),
                OrderStatus::Refunded => $this->payments->refund($locked->payment, $actor),
                default => null,
            };

            $this->activity->log(
                'order.status',
                "Order {$locked->order_number}: {$from->label()} → {$to->label()}",
                $locked,
                ['from' => $from->value, 'to' => $to->value, 'note' => $note],
                $actor?->id,
            );

            $order->setRawAttributes($locked->fresh()->getAttributes(), true);
        });

        OrderStatusChanged::dispatch($order, $from, $to);

        return $order;
    }

    public function cancelByCustomer(Order $order, User $customer): Order
    {
        if (! $order->canBeCancelledByCustomer()) {
            throw new InvalidOrderTransitionException(__('This order can no longer be cancelled. Please contact us.'));
        }

        return $this->transition($order, OrderStatus::Cancelled, $customer, 'Cancelled by customer');
    }

    public function requestReturn(Order $order, User $customer, string $reason): Order
    {
        if (! $order->canRequestReturn()) {
            throw new InvalidOrderTransitionException(__('This order is not eligible for a return.'));
        }

        $order->forceFill(['return_reason' => $reason])->save();

        return $this->transition($order, OrderStatus::ReturnRequested, $customer, 'Return requested: '.$reason);
    }

    /** Put every line of the order back into stock and log it. */
    protected function restock(Order $order, InventoryMovementType $type, ?User $actor, bool $releaseCoupon = false): void
    {
        foreach ($order->items as $item) {
            if (! $item->product) {
                continue; // product was permanently removed
            }

            $this->inventory->add($item->product, $item->variant, $item->quantity, $type, $order, $actor, 'Order '.$order->order_number);

            Product::withTrashed()->whereKey($item->product_id)
                ->update(['sales_count' => DB::raw('CASE WHEN sales_count >= '.(int) $item->quantity.' THEN sales_count - '.(int) $item->quantity.' ELSE 0 END')]);
        }

        if ($releaseCoupon) {
            $this->coupons->release($order);
        }
    }
}
