<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Product;
use App\Models\SkinType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    /** @return array<string, mixed> */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category()->id,
            'name' => 'Velvet Peptide Serum',
            'sku' => 'LM-TEST-001',
            'price' => '48.00',
            'stock' => 25,
            'low_stock_threshold' => 5,
            'status' => 'active',
        ], $overrides);
    }

    public function test_an_admin_can_create_a_product_with_images_variants_and_attributes(): void
    {
        Storage::fake('public');
        $admin = $this->staff('admin');
        $ingredient = Ingredient::create(['name' => 'Peptides', 'slug' => 'peptides']);
        $skinType = SkinType::create(['name' => 'Dry', 'slug' => 'dry']);

        $response = $this->actingAs($admin)->post('/admin/products', $this->payload([
            'sale_price' => '39.00',
            'benefits' => "Firms the skin\nSmooths fine lines",
            'is_featured' => '1',
            'model_type' => 'serum',
            'model_color' => '#D6C2A2',
            'ingredients' => [$ingredient->id],
            'skin_types' => [$skinType->id],
            'images' => [UploadedFile::fake()->image('front.jpg', 800, 800), UploadedFile::fake()->image('back.png', 800, 800)],
            'variants' => [
                ['name' => '30 ml', 'sku' => 'LM-TEST-001-30', 'price' => '48.00', 'stock' => 10, 'is_active' => '1'],
                ['name' => '50 ml', 'sku' => 'LM-TEST-001-50', 'price' => '68.00', 'sale_price' => '60.00', 'stock' => 5, 'is_active' => '1'],
            ],
        ]));

        $product = Product::where('sku', 'LM-TEST-001')->firstOrFail();
        $response->assertRedirect("/admin/products/{$product->id}/edit")->assertSessionHasNoErrors();

        $this->assertSame('velvet-peptide-serum', $product->slug);
        $this->assertSame('39.00', $product->sale_price);
        $this->assertSame(['Firms the skin', 'Smooths fine lines'], $product->benefits);
        $this->assertTrue($product->is_featured);
        $this->assertSame(25, $product->stock);
        $this->assertCount(2, $product->images);
        $this->assertTrue($product->images->first()->is_primary);
        Storage::disk('public')->assertExists($product->images->first()->path);
        $this->assertCount(2, $product->variants);
        $this->assertSame(15, $product->variants->sum('stock'));
        $this->assertTrue($product->ingredients->contains($ingredient));
        $this->assertTrue($product->skinTypes->contains($skinType));

        // Opening stock is written to the inventory history.
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'type' => 'initial', 'quantity' => 25, 'user_id' => $admin->id]);

        $this->get("/products/{$product->slug}")->assertOk()->assertSee('Velvet Peptide Serum');
    }

    public function test_product_input_is_validated(): void
    {
        $admin = $this->staff('admin');
        $this->product(attributes: ['sku' => 'DUPLICATE']);

        $this->actingAs($admin)->post('/admin/products', $this->payload([
            'name' => '', 'sku' => 'DUPLICATE', 'price' => '-5', 'sale_price' => '99.00', 'stock' => -1, 'status' => 'nonsense', 'category_id' => 9999,
        ]))->assertSessionHasErrors(['name', 'sku', 'price', 'stock', 'status', 'category_id']);

        $this->actingAs($admin)->post('/admin/products', $this->payload(['sale_price' => '48.00']))
            ->assertSessionHasErrors('sale_price');

        $this->assertSame(1, Product::count());
    }

    public function test_uploads_must_be_real_images_within_the_size_limit(): void
    {
        Storage::fake('public');
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('/admin/products', $this->payload([
            'images' => [UploadedFile::fake()->create('shell.php', 10, 'application/x-php')],
        ]))->assertSessionHasErrors('images.0');

        $this->actingAs($admin)->post('/admin/products', $this->payload([
            'images' => [UploadedFile::fake()->image('huge.jpg')->size(config('shop.uploads.image_max_kb') + 1)],
        ]))->assertSessionHasErrors('images.0');

        $this->assertSame(0, Product::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_an_admin_can_update_a_product(): void
    {
        $admin = $this->staff('admin');
        $product = $this->product(10, '40.00');

        $this->actingAs($admin)->get("/admin/products/{$product->id}/edit")->assertOk();

        $this->actingAs($admin)->put("/admin/products/{$product->id}", $this->payload([
            'category_id' => $product->category_id, 'name' => 'Renamed Serum', 'sku' => $product->sku,
            'price' => '55.50', 'stock' => 4, 'status' => 'draft',
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('Renamed Serum', $product->name);
        $this->assertSame('55.50', $product->price);
        $this->assertSame('draft', $product->status->value);
        $this->assertSame(4, $product->stock);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'type' => 'adjustment', 'quantity' => -6, 'stock_after' => 4]);

        // Draft products are not visible in the store.
        $this->get("/products/{$product->slug}")->assertNotFound();
    }

    public function test_an_admin_can_delete_a_product_and_its_images(): void
    {
        Storage::fake('public');
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('/admin/products', $this->payload(['images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]]));
        $product = Product::firstOrFail();
        [$first, $second] = $product->images->all();

        $this->actingAs($admin)->patch("/admin/products/{$product->id}/images/{$second->id}/primary")->assertRedirect();
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertFalse($first->fresh()->is_primary);

        $this->actingAs($admin)->delete("/admin/products/{$product->id}/images/{$first->id}")->assertRedirect();
        Storage::disk('public')->assertMissing($first->path);

        $this->actingAs($admin)->delete("/admin/products/{$product->id}")->assertRedirect('/admin/products');
        $this->assertSoftDeleted($product);
        $this->get("/products/{$product->slug}")->assertNotFound();
    }

    public function test_the_product_list_can_be_searched(): void
    {
        $admin = $this->staff('admin');
        $this->product(attributes: ['name' => 'Golden Oil', 'sku' => 'GOLD-1']);
        $this->product(attributes: ['name' => 'Clay Mask', 'sku' => 'CLAY-1']);

        $this->actingAs($admin)->get('/admin/products?q=golden')->assertOk()->assertSee('Golden Oil')->assertDontSee('Clay Mask');
    }
}
