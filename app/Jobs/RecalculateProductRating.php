<?php

namespace App\Jobs;

use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Re-computes the cached rating columns of a product from its APPROVED reviews.
 */
class RecalculateProductRating implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $productId)
    {
    }

    public function handle(): void
    {
        $stats = Review::query()
            ->where('product_id', $this->productId)
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as average')
            ->first();

        Product::withTrashed()->whereKey($this->productId)->update([
            'rating_count' => (int) $stats->total,
            'rating_avg' => round((float) $stats->average, 2),
        ]);
    }
}
