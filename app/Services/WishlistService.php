<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class WishlistService
{
    protected ?Collection $ids = null;

    protected ?int $loadedFor = null;

    /** Product ids in the signed-in customer's wishlist (one query per request). */
    public function ids(): Collection
    {
        $userId = Auth::id();

        if (! $userId) {
            return collect();
        }

        if ($this->ids === null || $this->loadedFor !== $userId) {
            $this->loadedFor = $userId;
            $this->ids = Wishlist::query()->where('user_id', $userId)->first()?->items()->pluck('product_id') ?? collect();
        }

        return $this->ids;
    }

    public function has(Product|int $product): bool
    {
        return $this->ids()->contains($product instanceof Product ? $product->id : $product);
    }

    /** @return bool true when the product is now in the wishlist */
    public function toggle(User $user, Product $product): bool
    {
        $wishlist = Wishlist::firstOrCreate(['user_id' => $user->id]);
        $existing = $wishlist->items()->where('product_id', $product->id)->first();

        $this->ids = null;

        if ($existing) {
            $existing->delete();

            return false;
        }

        $wishlist->items()->create(['product_id' => $product->id]);

        return true;
    }
}
