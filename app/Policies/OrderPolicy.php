<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Storefront rules: a customer may only touch their own orders.
 * (Admin order management is protected by the "orders.manage" gate.)
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->canBeCancelledByCustomer();
    }

    public function requestReturn(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->canRequestReturn();
    }

    public function submitPaymentProof(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->awaitsBankTransferProof();
    }
}
