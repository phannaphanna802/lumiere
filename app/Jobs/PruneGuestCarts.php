<?php

namespace App\Jobs;

use App\Models\Cart;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Scheduled daily (routes/console.php): removes abandoned guest carts.
 */
class PruneGuestCarts implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $olderThanDays = 14)
    {
    }

    public function handle(): void
    {
        Cart::query()
            ->whereNull('user_id')
            ->where('updated_at', '<', now()->subDays($this->olderThanDays))
            ->each(fn (Cart $cart) => $cart->delete());
    }
}
