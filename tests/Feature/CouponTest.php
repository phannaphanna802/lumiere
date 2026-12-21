<?php

namespace Tests\Feature;

use App\Exceptions\CouponException;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Services\CartService;
use App\Services\CouponService;
use Tests\TestCase;

class CouponTest extends TestCase
{
    public function test_a_percentage_coupon_reduces_the_total(): void
    {
        $customer = $this->customer();
        $cart = $this->cartFor($customer, $this->product(10, '50.00'), 2);
        Coupon::factory()->create(['code' => 'TEN', 'value' => '10.00']);

        $this->actingAs($customer)->post('/cart/coupon', ['code' => 'ten'])->assertRedirect()->assertSessionHas('success');

        $summary = app(CartService::class)->summarize($cart->fresh(), 'standard', $customer);
        $this->assertSame('100.00', $summary->subtotal());
        $this->assertSame('10.00', $summary->discount());
        $this->assertSame('90.00', $summary->total(), 'Free delivery applies above the threshold.');
    }

    public function test_a_fixed_coupon_never_discounts_more_than_the_subtotal(): void
    {
        $coupons = app(CouponService::class);
        $coupon = Coupon::factory()->fixed('30.00')->create();

        $this->assertSame(3000, $coupons->discountCents($coupon, 10000));
        $this->assertSame(1200, $coupons->discountCents($coupon, 1200));
    }

    public function test_a_percentage_coupon_respects_its_maximum_discount(): void
    {
        $coupon = Coupon::factory()->create(['value' => '50.00', 'max_discount_amount' => '20.00']);

        $this->assertSame(2000, app(CouponService::class)->discountCents($coupon, 10000));
        $this->assertSame(500, app(CouponService::class)->discountCents($coupon, 1000));
    }

    public function test_an_unknown_coupon_is_rejected(): void
    {
        $customer = $this->customer();
        $cart = $this->cartFor($customer, $this->product(), 1);

        $this->actingAs($customer)->post('/cart/coupon', ['code' => 'NOPE'])->assertSessionHasErrors(['code' => 'This coupon code does not exist.']);
        $this->actingAs($customer)->post('/cart/coupon', ['code' => "x' OR 1=1 --"])->assertSessionHasErrors('code');

        $this->assertNull($cart->fresh()->coupon_id);
    }

    public function test_an_expired_coupon_is_rejected(): void
    {
        $customer = $this->customer();
        $cart = $this->cartFor($customer, $this->product(), 1);
        Coupon::factory()->expired()->create(['code' => 'OLD']);

        $this->actingAs($customer)->post('/cart/coupon', ['code' => 'OLD'])->assertSessionHasErrors(['code' => 'This coupon has expired.']);
        $this->assertNull($cart->fresh()->coupon_id);
    }

    public function test_inactive_and_future_coupons_are_rejected(): void
    {
        $coupons = app(CouponService::class);

        try {
            $coupons->validate(Coupon::factory()->create(['is_active' => false]), 10000);
            $this->fail('An inactive coupon was accepted.');
        } catch (CouponException $e) {
            $this->assertSame('This coupon is not active.', $e->getMessage());
        }

        $this->expectException(CouponException::class);
        $coupons->validate(Coupon::factory()->create(['starts_at' => now()->addWeek()]), 10000);
    }

    public function test_the_minimum_order_amount_is_enforced(): void
    {
        $customer = $this->customer();
        $cart = $this->cartFor($customer, $this->product(10, '20.00'), 1);
        Coupon::factory()->create(['code' => 'BIG', 'min_order_amount' => '50.00']);

        $this->actingAs($customer)->post('/cart/coupon', ['code' => 'BIG'])->assertSessionHasErrors(['code' => 'This coupon requires a minimum order of '.money('50.00').'.']);
        $this->assertNull($cart->fresh()->coupon_id);

        $cart->items()->update(['quantity' => 3]);
        $this->actingAs($customer)->post('/cart/coupon', ['code' => 'BIG'])->assertSessionHas('success');
        $this->assertNotNull($cart->fresh()->coupon_id);
    }

    public function test_a_coupon_stops_applying_when_the_cart_drops_below_the_minimum(): void
    {
        $customer = $this->customer();
        $cart = $this->cartFor($customer, $this->product(10, '30.00'), 2);
        Coupon::factory()->create(['code' => 'BIG', 'min_order_amount' => '50.00']);
        $this->actingAs($customer)->post('/cart/coupon', ['code' => 'BIG']);

        $cart->items()->update(['quantity' => 1]);
        $summary = app(CartService::class)->summarize($cart->fresh(), 'standard', $customer);

        $this->assertSame('0.00', $summary->discount());
        $this->assertNotNull($summary->couponError);
    }

    public function test_the_global_usage_limit_is_enforced(): void
    {
        $customer = $this->customer();
        $this->cartFor($customer, $this->product(), 1);
        Coupon::factory()->create(['code' => 'LIMITED', 'usage_limit' => 5, 'used_count' => 5]);

        $this->actingAs($customer)->post('/cart/coupon', ['code' => 'LIMITED'])
            ->assertSessionHasErrors(['code' => 'This coupon has reached its usage limit.']);
    }

    public function test_a_coupon_cannot_be_used_twice_by_the_same_customer(): void
    {
        $customer = $this->customer();
        $product = $this->product(10, '50.00');
        $coupon = Coupon::factory()->create(['code' => 'ONCE', 'usage_limit_per_user' => 1]);

        $cart = $this->cartFor($customer, $product, 1);
        app(CartService::class)->applyCoupon($cart, 'ONCE', $customer);
        $order = $this->placeOrderFromCart($customer, $cart);

        $this->assertSame('ONCE', $order->coupon_code);
        $this->assertSame('5.00', $order->discount_total);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, CouponUsage::where('coupon_id', $coupon->id)->where('user_id', $customer->id)->count());

        // Second attempt: rejected at the cart ...
        $second = $this->cartFor($customer, $product, 1);
        $this->actingAs($customer)->post('/cart/coupon', ['code' => 'ONCE'])->assertSessionHasErrors(['code' => 'You have already used this coupon.']);

        // ... and again inside the checkout transaction, even if the cart row was tampered with.
        $second->forceFill(['coupon_id' => $coupon->id])->save();
        $this->actingAs($customer)->post('/checkout', $this->checkoutData())->assertSessionHas('error');

        $this->assertSame(1, $customer->orders()->count());
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(9, $product->fresh()->stock, 'The failed checkout was rolled back completely.');
    }

    public function test_another_customer_can_still_use_the_coupon(): void
    {
        $product = $this->product(10, '50.00');
        $coupon = Coupon::factory()->create(['code' => 'ONCE', 'usage_limit_per_user' => 1]);

        foreach ([$this->customer(), $this->customer()] as $customer) {
            $cart = $this->cartFor($customer, $product, 1);
            app(CartService::class)->applyCoupon($cart, 'ONCE', $customer);
            $this->placeOrderFromCart($customer, $cart);
        }

        $this->assertSame(2, $coupon->fresh()->used_count);
    }

    public function test_a_cancelled_order_gives_the_coupon_back(): void
    {
        $customer = $this->customer();
        $coupon = Coupon::factory()->create(['code' => 'ONCE']);
        $cart = $this->cartFor($customer, $this->product(10, '50.00'), 1);
        app(CartService::class)->applyCoupon($cart, 'ONCE', $customer);
        $order = $this->placeOrderFromCart($customer, $cart);

        $this->actingAs($customer)->post("/account/orders/{$order->order_number}/cancel")->assertRedirect();

        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertSame(0, CouponUsage::count());
    }

    public function test_a_coupon_can_be_removed_from_the_cart(): void
    {
        $customer = $this->customer();
        $cart = $this->cartFor($customer, $this->product(), 1);
        Coupon::factory()->create(['code' => 'TEN']);
        $this->actingAs($customer)->post('/cart/coupon', ['code' => 'TEN']);

        $this->actingAs($customer)->delete('/cart/coupon')->assertRedirect();

        $this->assertNull($cart->fresh()->coupon_id);
    }

    public function test_an_admin_can_manage_coupons(): void
    {
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('/admin/coupons', [
            'code' => 'spring20', 'type' => 'percent', 'value' => '20', 'min_order_amount' => '40',
            'usage_limit' => 100, 'usage_limit_per_user' => 1, 'expires_at' => now()->addMonth()->toDateString(), 'is_active' => '1',
        ])->assertRedirect('/admin/coupons')->assertSessionHasNoErrors();

        $coupon = Coupon::where('code', 'SPRING20')->firstOrFail();
        $this->assertSame('20.00', $coupon->value);
        $this->assertSame(100, $coupon->usage_limit);

        $this->actingAs($admin)->post('/admin/coupons', ['code' => 'SPRING20', 'type' => 'percent', 'value' => '150', 'usage_limit_per_user' => 0])
            ->assertSessionHasErrors(['code', 'value', 'usage_limit_per_user']);

        $this->actingAs($admin)->put("/admin/coupons/{$coupon->id}", [
            'code' => 'SPRING20', 'type' => 'fixed', 'value' => '5.50', 'usage_limit_per_user' => 2,
        ])->assertSessionHasNoErrors();
        $this->assertSame('fixed', $coupon->fresh()->type->value);
        $this->assertFalse($coupon->fresh()->is_active);

        $this->actingAs($admin)->delete("/admin/coupons/{$coupon->id}")->assertRedirect();
        $this->assertSoftDeleted($coupon);
    }
}
