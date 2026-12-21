<?php

namespace App\Contracts;

use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Contract for a future online payment gateway (ABA PayWay, Stripe, ...).
 *
 * IMPORTANT: an implementation must verify the payment with the provider
 * (signature check or server-to-server status call) inside verify().
 * PaymentService::confirmGatewayPayment() only marks a payment as paid when
 * verify() returns true - a browser redirect alone is never trusted.
 */
interface PaymentGateway
{
    /** Unique key, e.g. "aba_payway". */
    public function key(): string;

    /** URL the customer is redirected to in order to pay. */
    public function checkoutUrl(Payment $payment): string;

    /** Verify the callback / webhook really comes from the provider and the payment succeeded. */
    public function verify(Request $request, Payment $payment): bool;

    /** The provider's transaction id found in the callback. */
    public function transactionReference(Request $request): ?string;
}
