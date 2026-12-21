<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Services\CartService;
use Tests\TestCase;

class CartTest extends TestCase
{
    public function test_a_guest_can_add_a_product_to_the_cart(): void
    {
        $product = $this->product(10, '40.00');

        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect()->assertSessionHasNoErrors();

        $cart = Cart::firstOrFail();
        $this->assertNull($cart->user_id);
        $this->assertNotNull($cart->session_token);
        $this->assertSame(2, $cart->items()->firstOrFail()->quantity);

        $this->get('/cart')->assertOk()->assertSee($product->name)->assertSee('80.00');
    }

    public function test_adding_the_same_product_twice_increases_the_quantity(): void
    {
        $customer = $this->customer();
        $product = $this->product();

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 3]);

        $this->assertSame(1, CartItem::count());
        $this->assertSame(4, CartItem::firstOrFail()->quantity);
    }

    public function test_the_cart_answers_ajax_requests_with_json(): void
    {
        $product = $this->product(10, '40.00');

        $this->postJson('/cart', ['product_id' => $product->id, 'quantity' => 1])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 1);
    }

    public function test_a_product_cannot_be_added_beyond_its_stock(): void
    {
        $product = $this->product(2);

        $this->postJson('/cart', ['product_id' => $product->id, 'quantity' => 3])->assertStatus(422)->assertJsonPath('success', false);
        $this->assertSame(0, CartItem::count());

        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);
        $this->postJson('/cart', ['product_id' => $product->id, 'quantity' => 1])->assertStatus(422);
        $this->assertSame(2, CartItem::firstOrFail()->quantity);
    }

    public function test_out_of_stock_and_draft_products_cannot_be_added(): void
    {
        $soldOut = $this->product(0);
        $draft = $this->product(attributes: ['status' => 'draft']);

        $this->postJson('/cart', ['product_id' => $soldOut->id])->assertStatus(422);
        $this->postJson('/cart', ['product_id' => $draft->id])->assertNotFound();
        $this->postJson('/cart', ['product_id' => 999999])->assertStatus(422)->assertJsonValidationErrors('product_id');
        $this->postJson('/cart', ['product_id' => $soldOut->id, 'quantity' => -4])->assertStatus(422)->assertJsonValidationErrors('quantity');

        $this->assertSame(0, CartItem::count());
    }

    public function test_the_quantity_can_be_updated_and_an_item_removed(): void
    {
        $customer = $this->customer();
        $product = $this->product(5);
        $item = $this->cartFor($customer, $product, 1)->items()->firstOrFail();

        $this->actingAs($customer)->patch("/cart/items/{$item->id}", ['quantity' => 4])->assertRedirect();
        $this->assertSame(4, $item->fresh()->quantity);

        $this->actingAs($customer)->patchJson("/cart/items/{$item->id}", ['quantity' => 6])->assertStatus(422);
        $this->assertSame(4, $item->fresh()->quantity);

        $this->actingAs($customer)->delete("/cart/items/{$item->id}")->assertRedirect();
        $this->assertModelMissing($item);
    }

    public function test_a_quantity_of_zero_removes_the_item(): void
    {
        $customer = $this->customer();
        $item = $this->cartFor($customer, $this->product(), 2)->items()->firstOrFail();

        $this->actingAs($customer)->patch("/cart/items/{$item->id}", ['quantity' => 0]);

        $this->assertModelMissing($item);
    }

    public function test_a_customer_cannot_change_another_customers_cart(): void
    {
        $owner = $this->customer();
        $item = $this->cartFor($owner, $this->product(), 2)->items()->firstOrFail();

        $intruder = $this->customer();
        $this->actingAs($intruder)->patch("/cart/items/{$item->id}", ['quantity' => 5])->assertForbidden();
        $this->actingAs($intruder)->delete("/cart/items/{$item->id}")->assertForbidden();

        $this->assertSame(2, $item->fresh()->quantity);
    }

    public function test_the_cart_is_persistent_for_authenticated_users(): void
    {
        $customer = $this->customer();
        $product = $this->product();

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);
        $this->post('/logout');
        $this->flushSession();

        // A brand-new session (another device) still shows the same bag.
        $this->actingAs($customer)->get('/cart')->assertOk()->assertSee($product->name);
        $this->assertSame(2, (int) Cart::where('user_id', $customer->id)->firstOrFail()->items()->sum('quantity'));
    }

    public function test_a_guest_cart_is_merged_into_the_account_on_login(): void
    {
        $customer = $this->customer(['email' => 'dara@example.com']);
        $inAccount = $this->product(10);
        $asGuest = $this->product(10);
        $this->cartFor($customer, $inAccount, 1);

        $this->post('/cart', ['product_id' => $asGuest->id, 'quantity' => 2]);
        $this->post('/cart', ['product_id' => $inAccount->id, 'quantity' => 1]);
        $this->post('/login', ['email' => 'dara@example.com', 'password' => 'password'])->assertRedirect();

        $cart = Cart::where('user_id', $customer->id)->firstOrFail();
        $this->assertSame(1, Cart::count(), 'The guest cart is removed after the merge.');
        $this->assertSame(2, $cart->items()->where('product_id', $inAccount->id)->value('quantity'));
        $this->assertSame(2, $cart->items()->where('product_id', $asGuest->id)->value('quantity'));
    }

    public function test_totals_are_always_calculated_on_the_server(): void
    {
        $customer = $this->customer();
        $product = $this->product(10, '50.00', '35.00');

        // Extra "price" fields sent by a tampered form are ignored.
        $this->actingAs($customer)->postJson('/cart', ['product_id' => $product->id, 'quantity' => 2, 'price' => '0.01', 'unit_price' => '0.01'])->assertOk();

        $cart = Cart::where('user_id', $customer->id)->firstOrFail();
        $summary = app(CartService::class)->summarize($cart, 'standard', $customer);

        $this->assertSame('70.00', $summary->subtotal(), 'The sale price from the database is used.');
        $this->actingAs($customer)->get('/cart')->assertOk()->assertSee(money('70.00'));

        // A price change in the admin is reflected immediately - the cart stores no prices.
        $product->update(['sale_price' => null]);
        $this->assertSame('100.00', app(CartService::class)->summarize($cart->fresh(), 'standard', $customer)->subtotal());
    }

    public function test_delivery_fee_and_free_shipping_threshold_come_from_the_settings(): void
    {
        $customer = $this->customer();
        $carts = app(CartService::class);
        $fee = (string) setting('delivery_standard_fee');
        $threshold = (float) setting('free_shipping_threshold');

        $small = $this->cartFor($customer, $this->product(10, '10.00'), 1);
        $summary = $carts->summarize($small, 'standard', $customer);
        $this->assertSame(number_format((float) $fee, 2, '.', ''), $summary->shipping());
        $this->assertSame(number_format(10 + (float) $fee, 2, '.', ''), $summary->total());

        $small->items()->delete();
        $small->items()->create(['product_id' => $this->product(10, number_format($threshold + 1, 2, '.', ''))->id, 'quantity' => 1]);
        $this->assertSame('0.00', $carts->summarize($small->fresh(), 'standard', $customer)->shipping());
    }

    public function test_the_mini_cart_drawer_renders(): void
    {
        $customer = $this->customer();
        $product = $this->product();
        $this->cartFor($customer, $product, 1);

        $this->actingAs($customer)->get('/cart/drawer')->assertOk()->assertSee($product->name);
    }
}
