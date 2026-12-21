<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * "Recently viewed" products, kept in the visitor's session.
 */
class RecentlyViewedService
{
    public const SESSION_KEY = 'recently_viewed';

    public const LIMIT = 8;

    public function push(Product $product): void
    {
        $ids = collect(session(self::SESSION_KEY, []))
            ->reject(fn ($id) => (int) $id === $product->id)
            ->prepend($product->id)
            ->take(self::LIMIT)
            ->values()
            ->all();

        session([self::SESSION_KEY => $ids]);
    }

    public function products(?int $exceptId = null, int $limit = 4): Collection
    {
        $ids = collect(session(self::SESSION_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => $id === $exceptId)
            ->take($limit);

        if ($ids->isEmpty()) {
            return collect();
        }

        return Product::query()->active()->with(['images', 'category', 'variants'])
            ->whereIn('id', $ids)->get()
            ->sortBy(fn (Product $product) => $ids->search($product->id))
            ->values();
    }
}
