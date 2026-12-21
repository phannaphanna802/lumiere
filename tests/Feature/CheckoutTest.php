<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    public function test_the_checkout_page_needs_a_login_and_a_filled_cart(): void
    {
        $this->get('/checkout')->assertRedirect('/login');

        $customer = $this->customer();
        $this->actingAs($customer)->get('/checkout')->assertRedirect('/cart');

        $this->cartFor($customer, $this->product(), 1);
        $this->actingAs($customer)->get('/checkout')->assertOk()->assertSee('Cash on Delivery');
    }

    public function test_an_unverified_customer_must_verify_the_email_first(): void
    {
        config(['shop.require_verified_email' => true]);
        $customer = User::factory()->unverified()->create();
        $this->cartFor($customer, $this->product(), 1);

        $this->actingAs($customer)->get('/checkout')->assertRedirect('/verify-email');
        $this->actingAs($customer)->post('/checkout', $this->checkoutData())->assertRedirect('/verify-email');

        $this->assertSame(0, Order::count());
    }

    public function test_a_customer_can_place_a_cash_on_delivery_order(): void
    {
        Notification::fake();
        $customer = $this->customer();
        $product = $this->product(10, '45.00');
        $this->cartFor($customer, $product, 2);

        $response = $this->actingAs($customer)->post('/checkout', $this->checkoutData(['save_address' => '1']));

        $order = Order::firstOrFail();
        $response->assertRedirect("/checkout/confirmation/{$order->order_number}");

        $this->assertSame($customer->id, $order->user_id);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status, 'COD is unpaid until the courier collects the money.');
        $this->assertSame('90.00', $order->subtotal);
        $this->assertSame('0.00', $order->shipping_fee);
        $this->assertSame('90.00', $order->total);
        $this->assertSame('Phnom Penh', $order->shipping_city);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertSame(0, $customer->cart()->first()?->items()->count() ?? 0, 'The cart is emptied.');
        $this->assertSame(1, $customer->addresses()->count());

        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'method' => 'cod', 'status' => 'unpaid', 'amount' => '90.00']);
        Notification::assertSentTo($customer, OrderPlacedNotification::class);

        $this->actingAs($customer)->get("/checkout/confirmation/{$order->order_number}")->assertOk()->assertSee($order->order_number);
    }

    public function test_checkout_input_is_validated(): void
    {
        $customer = $this->customer();
        $this->cartFor($customer, $this->product(), 1);

        $this->withSession(['locale' => 'km'])->actingAs($customer)->post('/checkout', [
            'customer_name' => '', 'customer_email' => 'not-an-email', 'customer_phone' => 'abc',
            'delivery_method' => 'teleport', 'payment_method' => 'credit_card',
        ])->assertSessionHasErrors(['customer_name', 'customer_email', 'customer_phone', 'shipping_line1', 'shipping_city', 'shipping_country', 'delivery_method', 'payment_method'])
            ->assertSessionHasErrors(['customer_phone' => 'សូមបញ្ចូលលេខទូរស័ព្ទត្រឹមត្រូវ។']);

        $this->assertSame(0, Order::count());
    }

    public function test_prices_sent_by_the_browser_are_ignored(): void
    {
        $customer = $this->customer();
        $this->cartFor($customer, $this->product(10, '45.00'), 1);

        $this->actingAs($customer)->post('/checkout', $this->checkoutData([
            'total' => '0.01', 'subtotal' => '0.01', 'shipping_fee' => '0', 'discount_total' => '44.99', 'unit_price' => '0.01', 'payment_status' => 'paid', 'status' => 'delivered',
        ]))->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('45.00', $order->subtotal);
        $this->assertSame('4.00', $order->shipping_fee);
        $this->assertSame('49.00', $order->total);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->status);
    }

    public function test_express_delivery_uses_the_fee_from_the_settings(): void
    {
        $customer = $this->customer();
        $this->cartFor($customer, $this->product(10, '20.00'), 1);

        $this->actingAs($customer)->post('/checkout', $this->checkoutData(['delivery_method' => 'express']))->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('express', $order->delivery_method);
        $this->assertSame('9.00', $order->shipping_fee);
        $this->assertSame('29.00', $order->total);
    }

    public function test_a_disabled_payment_method_cannot_be_used(): void
    {
        Setting::where('key', 'payment_bank_transfer_enabled')->update(['value' => '0']);
        app(\App\Services\SettingsService::class)->flush();

        $customer = $this->customer();
        $this->cartFor($customer, $this->product(), 1);

        $this->actingAs($customer)->post('/checkout', $this->checkoutData(['payment_method' => 'bank_transfer']))
            ->assertSessionHasErrors('payment_method');

        $this->assertSame(0, Order::count());
    }

    public function test_checkout_fails_and_rolls_back_when_stock_ran_out(): void
    {
        $customer = $this->customer();
        $inStock = $this->product(5);
        $scarce = $this->product(3);
        $cart = $this->cartFor($customer, $inStock, 2);
        $cart->items()->create(['product_id' => $scarce->id, 'quantity' => 3]);

        // Somebody else buys the scarce product in the meantime.
        $scarce->forceFill(['stock' => 1])->save();

        $this->actingAs($customer)->post('/checkout', $this->checkoutData())->assertRedirect('/cart')->assertSessionHas('error');

        $this->assertSame(0, Order::count());
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(5, $inStock->fresh()->stock, 'The first line was rolled back with the transaction.');
        $this->assertSame(1, $scarce->fresh()->stock);
    }

    public function test_an_empty_cart_cannot_be_checked_out(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->post('/checkout', $this->checkoutData())->assertRedirect('/cart');

        $this->assertSame(0, Order::count());
    }

    public function test_buy_now_adds_the_product_and_goes_to_checkout(): void
    {
        $customer = $this->customer();
        $product = $this->product();

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1, 'buy_now' => '1'])->assertRedirect('/checkout');
    }
}
