<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'sku' => 'T-'.strtoupper(Str::random(8)),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'price' => '40.00',
            'sale_price' => null,
            'low_stock_threshold' => 5,
            'status' => ProductStatus::Active,
            'is_featured' => false,
        ];
    }

    /**
     * Stock is not mass assignable (it only changes through InventoryService),
     * so tests set it explicitly with this state.
     */
    public function stock(int $quantity): static
    {
        return $this->afterCreating(fn (Product $product) => $product->forceFill(['stock' => $quantity])->save());
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => ProductStatus::Draft]);
    }

    public function price(string $price, ?string $salePrice = null): static
    {
        return $this->state(fn () => ['price' => $price, 'sale_price' => $salePrice]);
    }
}
