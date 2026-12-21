<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\WishlistService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, WishlistService $wishlist): View
    {
        $user = $request->user();

        return view('account.dashboard', [
            'user' => $user,
            'recentOrders' => $user->orders()->with('items')->latest()->limit(3)->get(),
            'ordersCount' => $user->orders()->count(),
            'wishlistCount' => $wishlist->ids()->count(),
            'reviewsCount' => $user->reviews()->count(),
            'defaultAddress' => $user->addresses()->orderByDesc('is_default')->first(),
            'notifications' => $user->notifications()->latest()->limit(5)->get(),
        ]);
    }
}
