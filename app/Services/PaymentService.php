<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\PaymentProofSubmitted;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Payment status rules.
 *
 * A payment is created as UNPAID and can only become PAID through:
 *   - verify(): an authorised admin confirms the money was received
 *     (cash collected / bank transfer checked), or
 *   - confirmGatewayPayment(): a gateway callback that passed the gateway's
 *     server-side verification (prepared for future use).
 * There is intentionally no code path that lets a customer mark an order as paid.
 */
class PaymentService
{
    public function __construct(
        protected MediaService $media,
        protected ActivityLogger $activity,
    ) {
    }

    /** Customer uploads the bank transfer slip => "awaiting verification". */
    public function submitBankTransferProof(Order $order, string $reference, UploadedFile $proof): Payment
    {
        if (! $order->awaitsBankTransferProof()) {
            throw new DomainException(__('This order is not waiting for a bank transfer.'));
        }

        $payment = DB::transaction(function () use ($order, $reference, $proof) {
            $payment = $order->payments()->latest('id')->lockForUpdate()->firstOrFail();

            $payment->update([
                'transaction_reference' => $reference,
                'proof_path' => $this->media->storePrivate($proof, 'payment-proofs'),
                'note' => null,
            ]);

            $this->setStatus($payment, PaymentStatus::AwaitingVerification);
            $this->activity->log('payment.proof', "Payment slip uploaded for order {$order->order_number}", $order);

            return $payment;
        });

        PaymentProofSubmitted::dispatch($payment);

        return $payment;
    }

    /** Admin confirms the money has really been received. */
    public function verify(Payment $payment, User $admin, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $note) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            $allowed = $payment->method === PaymentMethod::BankTransfer
                ? [PaymentStatus::AwaitingVerification]
                : [PaymentStatus::Unpaid];

            if (! in_array($payment->status, $allowed, true)) {
                throw new DomainException($payment->method === PaymentMethod::BankTransfer
                    ? __('Only a bank transfer that is awaiting verification can be confirmed.')
                    : __('This payment cannot be marked as received.'));
            }

            if (! $payment->order->status->holdsStock()) {
                throw new DomainException(__('A cancelled or returned order cannot be marked as paid.'));
            }

            $payment->fill([
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'paid_at' => now(),
                'note' => $note,
            ]);

            $this->setStatus($payment, PaymentStatus::Paid);
            $this->activity->log('payment.verified', "Payment verified for order {$payment->order->order_number}", $payment->order, [], $admin->id);

            return $payment;
        });
    }

    /** Admin rejects an uploaded slip; the customer may upload a new one. */
    public function reject(Payment $payment, User $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== PaymentStatus::AwaitingVerification) {
                throw new DomainException(__('Only a payment awaiting verification can be rejected.'));
            }

            $payment->fill(['verified_by' => $admin->id, 'verified_at' => now(), 'note' => $reason]);
            $this->setStatus($payment, PaymentStatus::Failed);
            $this->activity->log('payment.rejected', "Payment rejected for order {$payment->order->order_number}", $payment->order, ['reason' => $reason], $admin->id);

            return $payment;
        });
    }

    public function refund(?Payment $payment, ?User $admin): Payment
    {
        if (! $payment || $payment->status !== PaymentStatus::Paid) {
            throw new DomainException(__('Only a paid payment can be refunded.'));
        }

        $payment->fill(['refunded_at' => now()]);
        $this->setStatus($payment, PaymentStatus::Refunded);
        $this->activity->log('payment.refunded', "Payment refunded for order {$payment->order->order_number}", $payment->order, [], $admin?->id);

        return $payment;
    }

    /**
     * Future online gateways: the payment is marked paid ONLY when the
     * gateway implementation has verified the callback server-side.
     */
    public function confirmGatewayPayment(Payment $payment, PaymentGateway $gateway, Request $request): Payment
    {
        if (! $gateway->verify($request, $payment)) {
            $this->activity->log('payment.gateway_rejected', "Unverified {$gateway->key()} callback for order {$payment->order->order_number}", $payment->order);

            throw new DomainException(__('Payment could not be verified.'));
        }

        return DB::transaction(function () use ($payment, $gateway, $request) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === PaymentStatus::Paid) {
                return $payment; // idempotent: gateways may call the webhook twice
            }

            $payment->fill([
                'gateway' => $gateway->key(),
                'transaction_reference' => $gateway->transactionReference($request),
                'gateway_payload' => $request->except(['password', 'card', 'cvv']),
                'paid_at' => now(),
                'verified_at' => now(),
            ]);

            $this->setStatus($payment, PaymentStatus::Paid);

            return $payment;
        });
    }

    /** Keep payments.status and the denormalised orders.payment_status in sync. */
    protected function setStatus(Payment $payment, PaymentStatus $status): void
    {
        $payment->status = $status;
        $payment->save();

        $payment->order()->update(['payment_status' => $status->value]);
        $payment->unsetRelation('order');
    }
}
