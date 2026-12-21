<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\WishlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function toggle(Request $request, Product $product, WishlistService $wishlist): JsonResponse|RedirectResponse
    {
        $added = $wishlist->toggle($request->user(), $product);
        $message = $added ? __('Saved to your wishlist.') : __('Removed from your wishlist.');

        if ($request->expectsJson()) {
            return response()->json(['added' => $added, 'message' => $message, 'count' => $wishlist->ids()->count()]);
        }

        return back()->with('success', $message);
    }
}
