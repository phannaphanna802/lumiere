<?php

namespace App\Notifications;

use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Your order '.$this->order->order_number.' has been received')
            ->greeting('Thank you, '.$this->order->customer_name.'!')
            ->line('We have received your order and will confirm it shortly.')
            ->line('Order number: '.$this->order->order_number)
            ->line('Total: '.money($this->order->total))
            ->line('Payment method: '.$this->order->payment_method->label());

        if ($this->order->payment_method === PaymentMethod::BankTransfer) {
            $mail->line('Please complete your bank transfer and upload the payment slip from your order page so we can verify it.');
        }

        return $mail->action('View your order', route('account.orders.show', $this->order));
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Order received',
            'message' => "Order {$this->order->order_number} was placed successfully.",
            'url' => route('account.orders.show', $this->order),
            'icon' => 'bag',
        ];
    }
}
