<?php

namespace Tests\Feature;

use App\Contracts\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    protected function bankTransferOrder(): Order
    {
        return $this->placeOrder($this->customer(), $this->product(10, '50.00'), 1, ['payment_method' => 'bank_transfer']);
    }

    /** A stand-in for a future online gateway whose callback is (not) authentic. */
    protected function gateway(bool $verified): PaymentGateway
    {
        return new class($verified) implements PaymentGateway
        {
            public function __construct(private bool $verified)
            {
            }

            public function key(): string
            {
                return 'test-gateway';
            }

            public function checkoutUrl(Payment $payment): string
            {
                return 'https://gateway.test/pay/'.$payment->id;
            }

            public function verify(Request $request, Payment $payment): bool
            {
                return $this->verified;
            }

            public function transactionReference(Request $request): ?string
            {
                return $request->input('txn');
            }
        };
    }

    public function test_a_new_order_is_never_paid_automatically(): void
    {
        foreach (['cod', 'bank_transfer'] as $method) {
            $order = $this->placeOrder($this->customer(), $this->product(10), 1, ['payment_method' => $method]);

            $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
            $this->assertSame(PaymentStatus::Unpaid, $order->payment->status);
            $this->assertNull($order->payment->paid_at);
        }
    }

    public function test_a_customer_uploads_a_bank_transfer_slip_to_the_private_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $order = $this->bankTransferOrder();

        $this->actingAs($order->user)->post("/account/orders/{$order->order_number}/payment-proof", [
            'transaction_reference' => 'ABA-778899',
            'proof' => UploadedFile::fake()->image('slip.jpg', 600, 900),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $payment = $order->payment()->firstOrFail();
        $this->assertSame(PaymentStatus::AwaitingVerification, $payment->status);
        $this->assertSame(PaymentStatus::AwaitingVerification, $order->fresh()->payment_status, 'Uploading a slip does NOT mark the order as paid.');
        $this->assertSame('ABA-778899', $payment->transaction_reference);
        $this->assertNull($payment->paid_at);
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->assertSame([], Storage::disk('public')->allFiles(), 'Slips are never publicly reachable.');
    }

    public function test_the_slip_upload_is_validated(): void
    {
        Storage::fake('local');
        $order = $this->bankTransferOrder();
        $url = "/account/orders/{$order->order_number}/payment-proof";

        $this->actingAs($order->user)->post($url, ['transaction_reference' => 'X', 'proof' => UploadedFile::fake()->create('slip.exe', 20, 'application/x-msdownload')])
            ->assertSessionHasErrors('proof');
        $this->actingAs($order->user)->post($url, ['transaction_reference' => 'X', 'proof' => UploadedFile::fake()->image('slip.jpg')->size(config('shop.uploads.proof_max_kb') + 1)])
            ->assertSessionHasErrors('proof');
        $this->actingAs($order->user)->post($url, ['proof' => UploadedFile::fake()->image('slip.jpg')])
            ->assertSessionHasErrors('transaction_reference');

        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_a_slip_cannot_be_uploaded_for_a_cod_order_or_by_a_stranger(): void
    {
        Storage::fake('local');
        $cod = $this->placeOrder($this->customer(), $this->product(10));
        $bank = $this->bankTransferOrder();
        $payload = fn () => ['transaction_reference' => 'X', 'proof' => UploadedFile::fake()->image('slip.jpg')];

        $this->actingAs($cod->user)->post("/account/orders/{$cod->order_number}/payment-proof", $payload())->assertForbidden();
        $this->actingAs($this->customer())->post("/account/orders/{$bank->order_number}/payment-proof", $payload())->assertForbidden();

        $this->assertSame(PaymentStatus::Unpaid, $bank->fresh()->payment_status);
    }

    public function test_only_an_admin_verification_marks_a_bank_transfer_as_paid(): void
    {
        Storage::fake('local');
        $admin = $this->staff('staff');
        $order = $this->bankTransferOrder();

        // Without a slip there is nothing to verify.
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/payment/verify")->assertSessionHas('error');
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);

        app(PaymentService::class)->submitBankTransferProof($order, 'ABA-1', UploadedFile::fake()->image('slip.jpg'));
        $this->actingAs($admin)->get("/admin/orders/{$order->id}/payment/proof")->assertOk();
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/payment/verify")->assertSessionHas('success');

        $payment = $order->payment()->firstOrFail();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertSame($admin->id, $payment->verified_by);
        $this->assertNotNull($payment->paid_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.verified', 'user_id' => $admin->id]);

        // Verifying twice is refused.
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/payment/verify")->assertSessionHas('error');
    }

    public function test_a_rejected_slip_lets_the_customer_upload_again(): void
    {
        Storage::fake('local');
        $admin = $this->staff('staff');
        $order = $this->bankTransferOrder();
        app(PaymentService::class)->submitBankTransferProof($order, 'ABA-1', UploadedFile::fake()->image('slip.jpg'));

        $this->actingAs($admin)->post("/admin/orders/{$order->id}/payment/reject")->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/payment/reject", ['reason' => 'Amount does not match'])->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);
        $this->assertNull($order->payment()->first()->paid_at);
        $this->assertTrue($order->fresh()->awaitsBankTransferProof());

        $this->actingAs($order->user)->post("/account/orders/{$order->order_number}/payment-proof", [
            'transaction_reference' => 'ABA-2', 'proof' => UploadedFile::fake()->image('slip2.jpg'),
        ])->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::AwaitingVerification, $order->fresh()->payment_status);
    }

    public function test_cash_on_delivery_is_marked_paid_only_by_staff(): void
    {
        $admin = $this->staff('staff');
        $order = $this->placeOrder($this->customer(), $this->product(10));

        // Delivering the parcel does not, by itself, record the money as received.
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
            app(OrderService::class)->transition($order, $status, $admin);
        }
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);

        $this->actingAs($admin)->post("/admin/orders/{$order->id}/payment/verify")->assertSessionHas('success');
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_a_customer_cannot_verify_a_payment(): void
    {
        $order = $this->bankTransferOrder();

        $this->actingAs($order->user)->post("/admin/orders/{$order->id}/payment/verify")->assertForbidden();
        $this->actingAs($order->user)->patch("/admin/orders/{$order->id}/status", ['status' => 'confirmed'])->assertForbidden();

        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_a_cancelled_order_cannot_be_marked_as_paid(): void
    {
        $admin = $this->staff('admin');
        $order = $this->placeOrder($this->customer(), $this->product(10));
        app(OrderService::class)->transition($order, OrderStatus::Cancelled, $admin);

        $this->expectException(DomainException::class);
        app(PaymentService::class)->verify($order->payment, $admin);
    }

    public function test_an_unverified_gateway_callback_never_marks_a_payment_as_paid(): void
    {
        $order = $this->bankTransferOrder();
        $request = Request::create('/gateway/callback', 'POST', ['txn' => 'FAKE-1', 'status' => 'success']);

        try {
            app(PaymentService::class)->confirmGatewayPayment($order->payment, $this->gateway(verified: false), $request);
            $this->fail('An unverified callback was accepted.');
        } catch (DomainException $e) {
            $this->assertSame('Payment could not be verified.', $e->getMessage());
        }

        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
        $this->assertNull($order->payment()->first()->paid_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.gateway_rejected']);
    }

    public function test_a_verified_gateway_callback_marks_the_payment_as_paid_once(): void
    {
        $order = $this->bankTransferOrder();
        $payments = app(PaymentService::class);
        $request = Request::create('/gateway/callback', 'POST', ['txn' => 'REAL-1']);

        $payment = $payments->confirmGatewayPayment($order->payment, $this->gateway(verified: true), $request);
        $paidAt = $payment->paid_at;

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertSame('test-gateway', $payment->gateway);
        $this->assertSame('REAL-1', $payment->transaction_reference);

        // Gateways often send the same webhook twice: the second call changes nothing.
        $again = $payments->confirmGatewayPayment($order->payment()->first(), $this->gateway(verified: true), $request);
        $this->assertTrue($paidAt->equalTo($again->paid_at));
    }
}
