<?php

namespace App\Repositories;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * All storefront catalog queries in one place.
 */
class ProductRepository
{
    public const SORTS = [
        'newest' => 'Newest',
        'popular' => 'Most popular',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'rating' => 'Top rated',
    ];

    /** SQL for "the price the customer pays" (sale price when it is a real discount). */
    protected const EFFECTIVE_PRICE = '(CASE WHEN sale_price IS NOT NULL AND sale_price > 0 AND sale_price < price THEN sale_price ELSE price END)';

    protected function base(): Builder
    {
        return Product::query()->active()->with(['images', 'category', 'variants']);
    }

    /**
     * @param  array<string, mixed>  $filters  validated ShopFilterRequest data
     */
    public function paginateForShop(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->base();

        if (filled($filters['q'] ?? null)) {
            // Bound parameter + escaped wildcards: safe against SQL injection.
            $term = '%'.addcslashes($filters['q'], '%_\\').'%';
            $query->where(function (Builder $q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('short_description', 'like', $term)
                    ->orWhere('sku', 'like', $term);
            });
        }

        if (filled($filters['category'] ?? null)) {
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', $filters['category']));
        }

        if (filled($filters['skin_type'] ?? null)) {
            $query->whereHas('skinTypes', fn (Builder $q) => $q->where('slug', $filters['skin_type']));
        }

        if (filled($filters['concern'] ?? null)) {
            $query->whereHas('concerns', fn (Builder $q) => $q->where('slug', $filters['concern']));
        }

        // The explicit CAST keeps the comparison numeric on every driver (PDO binds numbers as strings).
        if (filled($filters['min_price'] ?? null)) {
            $query->whereRaw(self::EFFECTIVE_PRICE.' >= CAST(? AS DECIMAL(10,2))', [$filters['min_price']]);
        }

        if (filled($filters['max_price'] ?? null)) {
            $query->whereRaw(self::EFFECTIVE_PRICE.' <= CAST(? AS DECIMAL(10,2))', [$filters['max_price']]);
        }

        if (! empty($filters['sale'])) {
            $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')->where('sale_price', '>', 0);
        }

        match ($filters['sort'] ?? 'newest') {
            'popular' => $query->orderByDesc('sales_count')->orderByDesc('views_count'),
            'price_asc' => $query->orderByRaw(self::EFFECTIVE_PRICE.' asc'),
            'price_desc' => $query->orderByRaw(self::EFFECTIVE_PRICE.' desc'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count'),
            default => $query->orderByDesc('created_at'),
        };

        return $query->orderBy('id')->paginate($perPage)->withQueryString();
    }

    public function bestSellers(int $limit = 8): Collection
    {
        return $this->base()->orderByDesc('sales_count')->orderByDesc('rating_avg')->limit($limit)->get();
    }

    public function featured(int $limit = 4): Collection
    {
        return $this->base()->where('is_featured', true)->latest()->limit($limit)->get();
    }

    public function related(Product $product, int $limit = 4): Collection
    {
        $related = $this->base()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->orderByDesc('sales_count')
            ->limit($limit)
            ->get();

        if ($related->count() < $limit) {
            $related = $related->concat(
                $this->base()
                    ->whereKeyNot($product->id)
                    ->whereNotIn('id', $related->pluck('id'))
                    ->orderByDesc('sales_count')
                    ->limit($limit - $related->count())
                    ->get()
            );
        }

        return $related;
    }

    public function priceBounds(): array
    {
        $row = Product::query()->active()
            ->selectRaw('MIN('.self::EFFECTIVE_PRICE.') as min_price, MAX('.self::EFFECTIVE_PRICE.') as max_price')
            ->first();

        return [(int) floor((float) $row->min_price), (int) ceil((float) $row->max_price)];
    }
}
