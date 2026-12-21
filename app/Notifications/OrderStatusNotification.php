<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order, public OrderStatus $status)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function headline(): string
    {
        return match ($this->status) {
            OrderStatus::Confirmed => 'Your order has been confirmed',
            OrderStatus::Processing => 'Your order is being prepared',
            OrderStatus::Shipped => 'Your order is on its way',
            OrderStatus::Delivered => 'Your order has been delivered',
            OrderStatus::Cancelled => 'Your order has been cancelled',
            OrderStatus::ReturnRequested => 'We received your return request',
            OrderStatus::Returned => 'Your return has been accepted',
            OrderStatus::Refunded => 'Your order has been refunded',
            default => 'Your order was updated',
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->headline().' - '.$this->order->order_number)
            ->greeting('Hello '.$this->order->customer_name.',')
            ->line($this->headline().'.')
            ->line('Order number: '.$this->order->order_number);

        if ($this->status === OrderStatus::Shipped && $this->order->tracking_number) {
            $mail->line('Tracking number: '.$this->order->tracking_number);
        }

        return $mail->action('Track your order', route('account.orders.show', $this->order));
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->headline(),
            'message' => "Order {$this->order->order_number} is now {$this->status->label()}.",
            'url' => route('account.orders.show', $this->order),
            'icon' => 'truck',
        ];
    }
}
