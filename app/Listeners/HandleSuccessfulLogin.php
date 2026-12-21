<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Login;

/**
 * After login: merge the guest cart into the customer's persistent cart
 * and remember the login time.
 */
class HandleSuccessfulLogin
{
    public function __construct(protected CartService $carts)
    {
    }

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->carts->mergeGuestCart($event->user, session(CartService::SESSION_KEY));

        $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
    }
}
