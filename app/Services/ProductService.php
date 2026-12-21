<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin product create / update. Keeps ProductController thin.
 */
class ProductService
{
    public function __construct(
        protected InventoryService $inventory,
        protected MediaService $media,
        protected ActivityLogger $activity,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data  validated ProductRequest data
     * @param  array<int, UploadedFile>  $images
     */
    public function create(array $data, array $images, User $admin): Product
    {
        return DB::transaction(function () use ($data, $images, $admin) {
            $product = new Product($this->attributes($data));
            $product->slug = $this->uniqueSlug($data['slug'] ?? $data['name']);
            $product->save();

            $this->syncRelations($product, $data);
            $this->syncVariants($product, $data['variants'] ?? [], $admin);

            if (($stock = (int) ($data['stock'] ?? 0)) > 0) {
                $this->inventory->add($product, null, $stock, InventoryMovementType::Initial, null, $admin, 'Initial stock');
            }

            $this->addImages($product, $images);
            $this->activity->log('product.created', "Product \"{$product->name}\" created", $product, [], $admin->id);

            return $product;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $images
     */
    public function update(Product $product, array $data, array $images, User $admin): Product
    {
        return DB::transaction(function () use ($product, $data, $images, $admin) {
            $product->fill($this->attributes($data));

            if (! empty($data['slug']) && $data['slug'] !== $product->slug) {
                $product->slug = $this->uniqueSlug($data['slug'], $product->id);
            }

            $product->save();

            $this->syncRelations($product, $data);
            $this->syncVariants($product, $data['variants'] ?? [], $admin);

            // Stock edited in the product form is still written to the ledger.
            if (array_key_exists('stock', $data) && $data['stock'] !== null) {
                $this->inventory->setStock($product, null, (int) $data['stock'], $admin, 'Edited in product form');
            }

            $this->addImages($product, $images);
            $this->activity->log('product.updated', "Product \"{$product->name}\" updated", $product, [], $admin->id);

            return $product;
        });
    }

    public function delete(Product $product, User $admin): void
    {
        // Soft delete: order history keeps pointing at the product.
        $product->delete();
        $this->activity->log('product.deleted', "Product \"{$product->name}\" deleted", $product, [], $admin->id);
    }

    public function deleteImage(ProductImage $image): void
    {
        $product = $image->product;
        $this->media->deletePublic($image->path);
        $image->delete();

        if ($image->is_primary && $next = $product->images()->first()) {
            $next->update(['is_primary' => true]);
        }
    }

    public function setPrimaryImage(ProductImage $image): void
    {
        ProductImage::where('product_id', $image->product_id)->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);
    }

    /* ---------------------------------------------------------------- Internals */

    protected function attributes(array $data): array
    {
        $attributes = Arr::only($data, [
            'category_id', 'name', 'sku', 'size_label', 'short_description', 'description',
            'usage_instructions', 'ingredients_list', 'price', 'sale_price', 'low_stock_threshold',
            'status', 'is_featured', 'model_type', 'model_color', 'meta_title', 'meta_description',
        ]);

        // Benefits are typed one per line in the admin form.
        $attributes['benefits'] = collect(preg_split('/\r\n|\r|\n/', (string) ($data['benefits'] ?? '')))
            ->map(fn ($line) => trim($line))->filter()->values()->all();

        $attributes['is_featured'] = (bool) ($data['is_featured'] ?? false);
        $attributes['sale_price'] = filled($data['sale_price'] ?? null) ? $data['sale_price'] : null;
        $attributes['model_type'] = filled($data['model_type'] ?? null) ? $data['model_type'] : null;

        return $attributes;
    }

    protected function syncRelations(Product $product, array $data): void
    {
        $product->ingredients()->sync($data['ingredients'] ?? []);
        $product->skinTypes()->sync($data['skin_types'] ?? []);
        $product->concerns()->sync($data['concerns'] ?? []);
    }

    /**
     * Create / update / remove variants from the repeater in the form.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function syncVariants(Product $product, array $rows, User $admin): void
    {
        $keptIds = [];

        foreach (array_values($rows) as $index => $row) {
            $variant = ! empty($row['id'])
                ? $product->variants()->whereKey($row['id'])->first()
                : null;

            $attributes = [
                'name' => $row['name'],
                'sku' => $row['sku'],
                'price' => $row['price'],
                'sale_price' => filled($row['sale_price'] ?? null) ? $row['sale_price'] : null,
                'is_active' => (bool) ($row['is_active'] ?? false),
                'sort_order' => $index,
            ];

            if ($variant) {
                $variant->update($attributes);
                $this->inventory->setStock($product, $variant, (int) ($row['stock'] ?? 0), $admin, 'Edited in product form');
            } else {
                /** @var ProductVariant $variant */
                $variant = $product->variants()->create($attributes);

                if (($stock = (int) ($row['stock'] ?? 0)) > 0) {
                    $this->inventory->add($product, $variant, $stock, InventoryMovementType::Initial, null, $admin, 'Initial stock');
                }
            }

            $keptIds[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $keptIds)->get()->each->delete();
    }

    /** @param array<int, UploadedFile> $images */
    protected function addImages(Product $product, array $images): void
    {
        $position = (int) $product->images()->max('sort_order');
        $hasPrimary = $product->images()->where('is_primary', true)->exists();

        foreach ($images as $file) {
            $product->images()->create([
                'path' => $this->media->storeImage($file, 'products'),
                'alt' => $product->name,
                'sort_order' => ++$position,
                'is_primary' => ! $hasPrimary,
            ]);

            $hasPrimary = true;
        }
    }

    public function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'product';
        $slug = $base;
        $i = 2;

        while (Product::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
