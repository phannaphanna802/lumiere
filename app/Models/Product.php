<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    // Counters (sales_count, rating_*) and stock are never mass assigned:
    // stock only changes through InventoryService so every change is logged.
    protected $fillable = [
        'category_id', 'name', 'slug', 'sku', 'size_label', 'short_description', 'description',
        'benefits', 'usage_instructions', 'ingredients_list', 'price', 'sale_price',
        'low_stock_threshold', 'status', 'is_featured', 'model_type', 'model_color',
        'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'benefits' => 'array',
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'rating_avg' => 'decimal:2',
            'is_featured' => 'boolean',
            'status' => ProductStatus::class,
            'stock' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    /* ---------------------------------------------------------------- Relations */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class);
    }

    public function skinTypes(): BelongsToMany
    {
        return $this->belongsToMany(SkinType::class);
    }

    public function concerns(): BelongsToMany
    {
        return $this->belongsToMany(Concern::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('status', ReviewStatus::Approved->value);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    /* ---------------------------------------------------------------- Scopes */

    /** Products visible on the storefront. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('products.status', ProductStatus::Active->value)
            ->whereHas('category', fn (Builder $c) => $c->where('is_active', true)->whereNull('deleted_at'));
    }

    /** Products (or any of their variants) at or below the low-stock threshold. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where(function (Builder $w) {
            $w->where(fn (Builder $p) => $p->whereDoesntHave('variants')->whereColumn('products.stock', '<=', 'products.low_stock_threshold'))
                ->orWhereHas('variants', fn (Builder $v) => $v->whereColumn('product_variants.stock', '<=', 'products.low_stock_threshold'));
        });
    }

    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where(function (Builder $w) {
            $w->where(fn (Builder $p) => $p->whereDoesntHave('variants')->where('products.stock', 0))
                ->orWhereHas('variants', fn (Builder $v) => $v->where('product_variants.stock', 0));
        });
    }

    /* ---------------------------------------------------------------- Pricing & stock */

    public function getIsOnSaleAttribute(): bool
    {
        return $this->sale_price !== null && (float) $this->sale_price > 0 && (float) $this->sale_price < (float) $this->price;
    }

    /** The price a customer actually pays for one unit (no variant). */
    public function getEffectivePriceAttribute(): string
    {
        return $this->is_on_sale ? $this->sale_price : $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        return $this->is_on_sale ? (int) round((1 - (float) $this->sale_price / (float) $this->price) * 100) : 0;
    }

    public function hasVariants(): bool
    {
        return $this->relationLoaded('variants')
            ? $this->variants->where('is_active', true)->isNotEmpty()
            : $this->activeVariants()->exists();
    }

    /** Sellable units: the sum of the active variants, or the product's own stock. */
    public function getAvailableStockAttribute(): int
    {
        if ($this->hasVariants()) {
            return (int) ($this->relationLoaded('variants')
                ? $this->variants->where('is_active', true)->sum('stock')
                : $this->activeVariants()->sum('stock'));
        }

        return (int) $this->stock;
    }

    public function getInStockAttribute(): bool
    {
        return $this->available_stock > 0;
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->available_stock <= $this->low_stock_threshold;
    }

    /* ---------------------------------------------------------------- Media */

    public function getPrimaryImageAttribute(): ?ProductImage
    {
        return $this->images->first();
    }

    public function getImageUrlAttribute(): string
    {
        return media_url($this->primary_image?->path);
    }

    public function getHoverImageUrlAttribute(): ?string
    {
        $second = $this->images->skip(1)->first();

        return $second ? media_url($second->path) : null;
    }

    public function has3dModel(): bool
    {
        return filled($this->model_type) && array_key_exists($this->model_type, config('shop.model_types'));
    }
}
