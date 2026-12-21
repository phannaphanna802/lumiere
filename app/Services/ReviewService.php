<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Events\ReviewSubmitted;
use App\Jobs\RecalculateProductRating;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;

class ReviewService
{
    public function __construct(protected ActivityLogger $activity)
    {
    }

    /** Has the customer received this product in a delivered order? */
    public function hasPurchased(User $user, Product $product): bool
    {
        return OrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn ($order) => $order->where('user_id', $user->id)->where('status', OrderStatus::Delivered->value))
            ->exists();
    }

    /**
     * Create or update the customer's review. It always goes (back) to
     * "pending" so an admin approves it before it is public.
     *
     * @param  array{rating: int, title?: ?string, body: string}  $data
     */
    public function submit(User $user, Product $product, array $data): Review
    {
        $review = Review::firstOrNew(['product_id' => $product->id, 'user_id' => $user->id]);
        $review->fill($data);
        $review->product_id = $product->id;
        $review->user_id = $user->id;
        $review->status = ReviewStatus::Pending;
        $review->is_featured = false;
        $review->is_verified_purchase = $this->hasPurchased($user, $product);
        $review->save();

        RecalculateProductRating::dispatch($product->id);
        ReviewSubmitted::dispatch($review);

        return $review;
    }

    public function moderate(Review $review, ReviewStatus $status, ?User $admin = null): Review
    {
        $review->status = $status;

        if ($status !== ReviewStatus::Approved) {
            $review->is_featured = false;
        }

        $review->save();

        RecalculateProductRating::dispatch($review->product_id);
        $this->activity->log('review.'.$status->value, "Review #{$review->id} marked as {$status->label()}", $review, [], $admin?->id);

        return $review;
    }

    public function delete(Review $review, ?User $actor = null): void
    {
        $productId = $review->product_id;
        $review->delete();

        RecalculateProductRating::dispatch($productId);
        $this->activity->log('review.deleted', "Review #{$review->id} deleted", null, ['product_id' => $productId], $actor?->id);
    }
}
