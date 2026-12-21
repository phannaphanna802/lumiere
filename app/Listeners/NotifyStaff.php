<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\ContactMessageReceived;
use App\Events\LowStockDetected;
use App\Events\OrderPlaced;
use App\Events\OrderStatusChanged;
use App\Events\PaymentProofSubmitted;
use App\Events\ReviewSubmitted;
use App\Models\User;
use App\Notifications\AdminAlert;
use Illuminate\Support\Facades\Notification;

/**
 * Feeds the admin notification center. Each alert is sent only to the
 * staff members who hold the permission of the matching module.
 */
class NotifyStaff
{
    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $order = $event->order;

        $this->alert('orders.manage', new AdminAlert(
            'New order '.$order->order_number,
            $order->customer_name.' placed an order of '.money($order->total).'.',
            route('admin.orders.show', $order->id),
            'bag',
        ));
    }

    public function handleOrderStatusChanged(OrderStatusChanged $event): void
    {
        if (! in_array($event->to, [OrderStatus::ReturnRequested, OrderStatus::Cancelled], true)) {
            return;
        }

        $this->alert('orders.manage', new AdminAlert(
            $event->to === OrderStatus::Cancelled ? 'Order cancelled' : 'Return requested',
            "Order {$event->order->order_number} is now {$event->to->label()}.",
            route('admin.orders.show', $event->order->id),
            'refresh',
        ));
    }

    public function handlePaymentProof(PaymentProofSubmitted $event): void
    {
        $order = $event->payment->order;

        $this->alert('orders.manage', new AdminAlert(
            'Payment slip to verify',
            "A bank transfer slip was uploaded for order {$order->order_number}.",
            route('admin.orders.show', $order->id),
            'card',
        ));
    }

    public function handleLowStock(LowStockDetected $event): void
    {
        $name = $event->product->name.($event->variant ? " ({$event->variant->name})" : '');

        $this->alert('inventory.manage', new AdminAlert(
            $event->stock === 0 ? 'Out of stock' : 'Low stock',
            "{$name} has {$event->stock} unit(s) left.",
            route('admin.inventory.index', ['filter' => 'low']),
            'box',
        ));
    }

    public function handleReview(ReviewSubmitted $event): void
    {
        $this->alert('reviews.manage', new AdminAlert(
            'New review to moderate',
            "{$event->review->user->name} rated {$event->review->product->name} {$event->review->rating}/5.",
            route('admin.reviews.index', ['status' => 'pending']),
            'star',
        ));
    }

    public function handleContactMessage(ContactMessageReceived $event): void
    {
        $this->alert('content.manage', new AdminAlert(
            'New contact message',
            "{$event->message->name}: {$event->message->subject}",
            route('admin.messages.show', $event->message->id),
            'mail',
        ));
    }

    protected function alert(string $permission, AdminAlert $alert): void
    {
        Notification::send(User::query()->withPermission($permission)->get(), $alert);
    }
}
