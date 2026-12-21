<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\WishlistService;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function __invoke(WishlistService $wishlist): View
    {
        return view('account.wishlist', [
            'products' => Product::query()->active()
                ->with(['images', 'category', 'variants'])
                ->whereIn('id', $wishlist->ids())
                ->get(),
        ]);
    }
}
