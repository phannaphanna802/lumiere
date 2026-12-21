<?php

namespace Tests;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CheckoutService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

/**
 * Every feature test starts from a migrated, empty database with the
 * roles / permissions and store settings a real installation always has.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite(); // tests do not need the compiled CSS/JS
        $this->seed([RolePermissionSeeder::class, SettingsSeeder::class]);
    }

    protected function customer(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    /** @param 'super-admin'|'admin'|'staff' $role */
    protected function staff(string $role = 'admin', array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }

    protected function product(int $stock = 10, string $price = '40.00', ?string $salePrice = null, array $attributes = []): Product
    {
        return Product::factory()->price($price, $salePrice)->stock($stock)->create($attributes);
    }

    /** A cart row for the user, created directly (the HTTP flow is covered by CartTest). */
    protected function cartFor(User $user, Product $product, int $quantity = 1): Cart
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);

        return $cart;
    }

    /** @return array<string, string> valid checkout form input */
    protected function checkoutData(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Test Customer',
            'customer_email' => 'buyer@example.com',
            'customer_phone' => '+855 12 345 678',
            'shipping_line1' => 'No. 1, Street 240',
            'shipping_city' => 'Phnom Penh',
            'shipping_country' => 'Cambodia',
            'delivery_method' => 'standard',
            'payment_method' => 'cod',
        ], $overrides);
    }

    /** Place a real order through the CheckoutService. */
    protected function placeOrder(User $user, Product $product, int $quantity = 1, array $overrides = []): Order
    {
        $cart = $this->cartFor($user, $product, $quantity);

        return app(CheckoutService::class)->placeOrder($user, $cart, $this->checkoutData($overrides));
    }

    /** Place a real order from an existing cart (keeps an applied coupon). */
    protected function placeOrderFromCart(User $user, Cart $cart, array $overrides = []): Order
    {
        return app(CheckoutService::class)->placeOrder($user, $cart->fresh(), $this->checkoutData($overrides));
    }

    /** Stock is not mass assignable (only the InventoryService changes it), so tests set it explicitly. */
    protected function variant(Product $product, string $name, string $price, int $stock, ?string $salePrice = null): ProductVariant
    {
        $variant = $product->variants()->make(['name' => $name, 'sku' => $product->sku.'-'.Str::slug($name), 'price' => $price, 'sale_price' => $salePrice, 'is_active' => true]);
        $variant->stock = $stock;
        $variant->save();

        return $variant;
    }

    protected function category(array $attributes = []): Category
    {
        return Category::factory()->create($attributes);
    }
}
