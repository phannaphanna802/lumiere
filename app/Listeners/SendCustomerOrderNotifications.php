<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Events\OrderStatusChanged;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderStatusNotification;

/**
 * E-mails + in-app notifications for the customer.
 * (Listeners are auto-discovered: every public handle* method is registered.)
 */
class SendCustomerOrderNotifications
{
    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $event->order->user?->notify(new OrderPlacedNotification($event->order));
    }

    public function handleOrderStatusChanged(OrderStatusChanged $event): void
    {
        $event->order->user?->notify(new OrderStatusNotification($event->order, $event->to));
    }
}
