<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Order;
use App\Notifications\OrderStatusNotification;
use App\Services\OrderService;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrderTest extends TestCase
{
    public function test_an_order_stores_a_price_snapshot_of_every_item(): void
    {
        $customer = $this->customer();
        $product = $this->product(10, '60.00', '48.00', ['name' => 'Golden Oil', 'sku' => 'GOLD-1']);

        $order = $this->placeOrder($customer, $product, 2);
        $item = $order->items()->firstOrFail();

        $this->assertSame('Golden Oil', $item->product_name);
        $this->assertSame('GOLD-1', $item->sku);
        $this->assertSame('48.00', $item->unit_price);
        $this->assertSame('96.00', $item->line_total);

        // Later catalog changes never rewrite history.
        $product->update(['name' => 'Renamed', 'price' => '99.00', 'sale_price' => null]);
        $product->delete();

        $item->refresh();
        $this->assertSame('Golden Oil', $item->product_name);
        $this->assertSame('48.00', $item->unit_price);
        $this->assertSame('96.00', $order->fresh()->subtotal);
    }

    public function test_a_variant_order_uses_the_variant_price_and_stock(): void
    {
        $customer = $this->customer();
        $product = $this->product(0, '40.00');
        $variant = $this->variant($product, '50 ml', '70.00', 4, '63.00');

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->actingAs($customer)->post('/checkout', $this->checkoutData())->assertRedirect();

        $item = Order::firstOrFail()->items()->firstOrFail();
        $this->assertSame('50 ml', $item->variant_name);
        $this->assertSame($variant->sku, $item->sku);
        $this->assertSame('63.00', $item->unit_price);
        $this->assertSame(2, $variant->fresh()->stock);
    }

    public function test_order_numbers_are_unique(): void
    {
        $customer = $this->customer();
        $product = $this->product(10);

        $numbers = collect(range(1, 4))->map(fn () => $this->placeOrder($customer, $product)->order_number);

        $this->assertCount(4, $numbers->unique());
    }

    public function test_an_admin_moves_an_order_through_the_whole_flow(): void
    {
        Notification::fake();
        $admin = $this->staff('staff');
        $customer = $this->customer();
        $order = $this->placeOrder($customer, $this->product(10));

        $this->actingAs($admin)->get("/admin/orders/{$order->id}")->assertOk()->assertSee($order->order_number);

        foreach (['confirmed', 'processing', 'shipped', 'delivered'] as $status) {
            $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", [
                'status' => $status, 'tracking_number' => $status === 'shipped' ? 'KH123456789' : null,
            ])->assertRedirect()->assertSessionHas('success');

            $this->assertSame($status, $order->fresh()->status->value);
        }

        $order->refresh();
        $this->assertSame('KH123456789', $order->tracking_number);
        $this->assertNotNull($order->confirmed_at);
        $this->assertNotNull($order->shipped_at);
        $this->assertNotNull($order->delivered_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'order.status', 'user_id' => $admin->id]);
        Notification::assertSentToTimes($customer, OrderStatusNotification::class, 4);
    }

    public function test_steps_of_the_flow_cannot_be_skipped(): void
    {
        $admin = $this->staff('admin');
        $order = $this->placeOrder($this->customer(), $this->product(10));

        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'delivered'])->assertSessionHas('error');
        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'shipped'])->assertSessionHas('error');
        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'banana'])->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        $this->expectException(InvalidOrderTransitionException::class);
        app(OrderService::class)->transition($order, OrderStatus::Refunded, $admin);
    }

    public function test_cancelling_an_order_puts_the_stock_back(): void
    {
        $admin = $this->staff('admin');
        $product = $this->product(10);
        $order = $this->placeOrder($this->customer(), $product, 3);
        $this->assertSame(7, $product->fresh()->stock);

        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'cancelled', 'note' => 'Customer called'])->assertSessionHas('success');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'type' => 'cancellation', 'quantity' => 3, 'stock_after' => 10]);

        // A cancelled order cannot be revived (stock would be sold twice).
        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'confirmed'])->assertSessionHas('error');
    }

    public function test_a_shipped_order_can_no_longer_be_cancelled(): void
    {
        $admin = $this->staff('admin');
        $orders = app(OrderService::class);
        $order = $this->placeOrder($this->customer(), $this->product(10));
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped] as $status) {
            $orders->transition($order, $status, $admin);
        }

        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'cancelled'])->assertSessionHas('error');

        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }

    public function test_a_return_restocks_and_a_refund_needs_a_paid_order(): void
    {
        $admin = $this->staff('admin');
        $orders = app(OrderService::class);
        $product = $this->product(10);
        $order = $this->placeOrder($this->customer(), $product, 2);
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
            $orders->transition($order, $status, $admin);
        }

        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'returned'])->assertSessionHas('success');
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'type' => 'return', 'quantity' => 2]);

        // COD money was never recorded as received => nothing to refund.
        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'refunded'])->assertSessionHas('error');
        $this->assertSame(OrderStatus::Returned, $order->fresh()->status);
    }

    public function test_a_paid_and_returned_order_can_be_refunded(): void
    {
        $admin = $this->staff('admin');
        $orders = app(OrderService::class);
        $order = $this->placeOrder($this->customer(), $this->product(10), 1);
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
            $orders->transition($order, $status, $admin);
        }
        $this->actingAs($admin)->post("/admin/orders/{$order->id}/payment/verify")->assertSessionHas('success');
        $orders->transition($order, OrderStatus::Returned, $admin);

        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'refunded'])->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(OrderStatus::Refunded, $order->status);
        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
        $this->assertNotNull($order->payment->refunded_at);
    }

    public function test_the_admin_order_list_can_be_filtered(): void
    {
        Notification::fake(); // keeps "new order" alerts out of the top bar, so only the table is asserted
        $admin = $this->staff('staff');
        $first = $this->placeOrder($this->customer(), $this->product(10));
        $second = $this->placeOrder($this->customer(), $this->product(10));
        app(OrderService::class)->transition($second, OrderStatus::Confirmed, $admin);

        $this->actingAs($admin)->get('/admin/orders?status=confirmed')->assertOk()->assertSee($second->order_number)->assertDontSee($first->order_number);
        $this->actingAs($admin)->get('/admin/orders?q='.$first->order_number)->assertOk()->assertSee($first->order_number)->assertDontSee($second->order_number);
    }
}
