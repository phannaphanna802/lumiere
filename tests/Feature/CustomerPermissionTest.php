<?php

namespace Tests\Feature;

use App\Models\Address;
use Tests\TestCase;

class CustomerPermissionTest extends TestCase
{
    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/orders')->assertRedirect('/admin/login');
    }

    public function test_a_customer_can_never_open_an_admin_page(): void
    {
        $customer = $this->customer();

        foreach (['/admin', '/admin/products', '/admin/orders', '/admin/customers', '/admin/settings', '/admin/users', '/admin/reports', '/admin/inventory'] as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }
    }

    public function test_a_customer_cannot_perform_admin_actions(): void
    {
        $customer = $this->customer();
        $product = $this->product();

        $this->actingAs($customer)->delete("/admin/products/{$product->id}")->assertForbidden();
        $this->actingAs($customer)->post('/admin/inventory/adjust', ['product_id' => $product->id, 'mode' => 'set', 'quantity' => 999, 'note' => 'hack'])->assertForbidden();
        $this->actingAs($customer)->put('/admin/settings', ['store_name' => 'Hacked'])->assertForbidden();

        $this->assertNotSoftDeleted($product);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_a_customer_can_use_their_own_account_pages(): void
    {
        $customer = $this->customer();

        foreach (['/account', '/account/profile', '/account/orders', '/account/addresses', '/account/wishlist', '/account/reviews'] as $url) {
            $this->actingAs($customer)->get($url)->assertOk();
        }
    }

    public function test_a_customer_cannot_see_or_change_someone_elses_address(): void
    {
        $owner = $this->customer();
        $intruder = $this->customer();
        $address = Address::factory()->for($owner)->create(['city' => 'Phnom Penh']);

        $this->actingAs($intruder)->get("/account/addresses/{$address->id}/edit")->assertForbidden();
        $this->actingAs($intruder)->put("/account/addresses/{$address->id}", [
            'label' => 'Home', 'recipient_name' => 'X', 'phone' => '012 345 678', 'line1' => 'Y', 'city' => 'Hacked', 'country' => 'Z',
        ])->assertForbidden();
        $this->actingAs($intruder)->delete("/account/addresses/{$address->id}")->assertForbidden();

        $this->assertSame('Phnom Penh', $address->fresh()->city);
    }

    public function test_a_customer_can_manage_their_own_addresses(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->post('/account/addresses', [
            'label' => 'Home', 'recipient_name' => 'Dara Sok', 'phone' => '+855 12 345 678',
            'line1' => 'No. 45, Street 178', 'city' => 'Phnom Penh', 'country' => 'Cambodia', 'is_default' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $address = $customer->addresses()->firstOrFail();
        $this->assertTrue($address->is_default);

        $this->actingAs($customer)->delete("/account/addresses/{$address->id}")->assertRedirect();
        $this->assertSame(0, $customer->addresses()->count());
    }

    public function test_a_customer_can_update_profile_and_password(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->put('/account/profile', ['name' => 'Renamed', 'email' => $customer->email, 'phone' => '012 345 678'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $customer->fresh()->name);

        $this->actingAs($customer)->put('/account/password', [
            'current_password' => 'wrong', 'password' => 'new-password1', 'password_confirmation' => 'new-password1',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->actingAs($customer)->put('/account/password', [
            'current_password' => 'password', 'password' => 'new-password1', 'password_confirmation' => 'new-password1',
        ])->assertSessionHasNoErrors();
    }

    public function test_the_wishlist_can_be_toggled(): void
    {
        $customer = $this->customer();
        $product = $this->product();

        $this->actingAs($customer)->post("/wishlist/{$product->id}")->assertRedirect();
        $this->assertSame(1, $customer->wishlist->items()->count());

        $this->actingAs($customer)->post("/wishlist/{$product->id}")->assertRedirect();
        $this->assertSame(0, $customer->wishlist->items()->count());
    }
}
