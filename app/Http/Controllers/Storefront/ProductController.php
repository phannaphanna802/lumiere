<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Repositories\ProductRepository;
use App\Services\RecentlyViewedService;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Request $request, Product $product, ProductRepository $products, RecentlyViewedService $recent, ReviewService $reviews): View
    {
        // Draft / archived products and products of hidden categories are not public.
        abort_unless(Product::query()->active()->whereKey($product->id)->exists(), 404);

        $product->load(['images', 'category', 'variants', 'ingredients', 'skinTypes', 'concerns']);
        $product->increment('views_count');

        $recentlyViewed = $recent->products(exceptId: $product->id);
        $recent->push($product);

        $user = $request->user();

        return view('storefront.products.show', [
            'product' => $product,
            'reviews' => $product->approvedReviews()->with('user:id,name')->latest()->paginate(5)->withQueryString(),
            'ratingBreakdown' => $product->approvedReviews()->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating'),
            'ownReview' => $user ? $product->reviews()->where('user_id', $user->id)->first() : null,
            'hasPurchased' => $user ? $reviews->hasPurchased($user, $product) : false,
            'related' => $products->related($product),
            'recentlyViewed' => $recentlyViewed,
        ]);
    }
}
