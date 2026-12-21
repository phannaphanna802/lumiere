<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Services\OrderService;
use Tests\TestCase;

class CustomerOrderAccessTest extends TestCase
{
    public function test_a_customer_sees_only_their_own_orders_in_the_history(): void
    {
        $mine = $this->placeOrder($owner = $this->customer(), $this->product(10));
        $theirs = $this->placeOrder($this->customer(), $this->product(10));

        $this->actingAs($owner)->get('/account/orders')->assertOk()->assertSee($mine->order_number)->assertDontSee($theirs->order_number);
    }

    public function test_a_customer_can_open_their_own_order_with_tracking(): void
    {
        $admin = $this->staff('admin');
        $order = $this->placeOrder($owner = $this->customer(), $this->product(10, attributes: ['name' => 'Golden Oil']));
        $order->forceFill(['tracking_number' => 'KH-TRACK-42'])->save();
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped] as $status) {
            app(OrderService::class)->transition($order, $status, $admin);
        }

        $this->actingAs($owner)->get("/account/orders/{$order->order_number}")
            ->assertOk()->assertSee($order->order_number)->assertSee('Golden Oil')->assertSee('KH-TRACK-42')->assertSee('Shipped');
    }

    public function test_a_customer_cannot_open_someone_elses_order(): void
    {
        $order = $this->placeOrder($this->customer(), $this->product(10));
        $intruder = $this->customer();

        $this->actingAs($intruder)->get("/account/orders/{$order->order_number}")->assertForbidden();
        $this->actingAs($intruder)->get("/checkout/confirmation/{$order->order_number}")->assertForbidden();
    }

    public function test_orders_cannot_be_looked_up_by_their_numeric_id(): void
    {
        $order = $this->placeOrder($owner = $this->customer(), $this->product(10));

        $this->actingAs($owner)->get("/account/orders/{$order->id}")->assertNotFound();
    }

    public function test_a_guest_is_redirected_to_the_login(): void
    {
        $order = $this->placeOrder($this->customer(), $this->product(10));

        $this->get("/account/orders/{$order->order_number}")->assertRedirect('/login');
    }

    public function test_a_customer_can_cancel_a_pending_order_only(): void
    {
        $admin = $this->staff('admin');
        $product = $this->product(10);
        $order = $this->placeOrder($owner = $this->customer(), $product, 2);

        $this->actingAs($owner)->post("/account/orders/{$order->order_number}/cancel")->assertRedirect();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);

        $confirmed = $this->placeOrder($owner, $product, 1);
        app(OrderService::class)->transition($confirmed, OrderStatus::Confirmed, $admin);

        // It is their own order, so they get a friendly message instead of a 403 - but nothing changes.
        $this->actingAs($owner)->post("/account/orders/{$confirmed->order_number}/cancel")->assertRedirect()->assertSessionHas('error');
        $this->assertSame(9, $product->fresh()->stock);
        $this->assertSame(OrderStatus::Confirmed, $confirmed->fresh()->status);
    }

    public function test_a_customer_cannot_cancel_or_return_someone_elses_order(): void
    {
        $order = $this->placeOrder($this->customer(), $this->product(10));
        $intruder = $this->customer();

        $this->actingAs($intruder)->post("/account/orders/{$order->order_number}/cancel")->assertForbidden();
        $this->actingAs($intruder)->post("/account/orders/{$order->order_number}/return", ['reason' => 'I would like my money back please'])->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_a_delivered_order_can_be_returned_within_the_return_window(): void
    {
        $admin = $this->staff('admin');
        $order = $this->placeOrder($owner = $this->customer(), $this->product(10));
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
            app(OrderService::class)->transition($order, $status, $admin);
        }

        $this->actingAs($owner)->post("/account/orders/{$order->order_number}/return", ['reason' => 'short'])->assertSessionHasErrors('reason');
        $this->actingAs($owner)->post("/account/orders/{$order->order_number}/return", ['reason' => 'The texture does not suit my skin.'])->assertRedirect()->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::ReturnRequested, $order->status);
        $this->assertSame('The texture does not suit my skin.', $order->return_reason);
    }

    public function test_the_return_window_closes(): void
    {
        $admin = $this->staff('admin');
        $order = $this->placeOrder($owner = $this->customer(), $this->product(10));
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
            app(OrderService::class)->transition($order, $status, $admin);
        }

        $this->travel((int) setting('return_window_days', 14) + 1)->days();

        $this->actingAs($owner)->post("/account/orders/{$order->order_number}/return", ['reason' => 'The texture does not suit my skin.'])->assertForbidden();
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }
}
