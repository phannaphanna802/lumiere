<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\Category;
use App\Services\CartService;
use App\Services\SettingsService;
use App\Services\WishlistService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * View composers: data every layout needs, loaded in one place instead of
 * being repeated in each controller.
 */
class ViewServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('layouts.storefront', function ($view) {
            $view->with([
                'navCategories' => Category::query()->active()->ordered()->get(['id', 'name', 'slug']),
                'announcements' => Banner::query()->active()->placement('announcement')->get(['id', 'title', 'cta_url']),
                'cartCount' => app(CartService::class)->count(),
                'wishlistCount' => app(WishlistService::class)->ids()->count(),
                'supportChatEnabled' => app(SettingsService::class)->bool('ai_enabled'),
            ]);
        });

        View::composer('layouts.admin', function ($view) {
            $user = Auth::user();

            $view->with([
                'adminUser' => $user,
                'unreadNotifications' => $user ? $user->unreadNotifications()->latest()->limit(8)->get() : collect(),
                'unreadCount' => $user ? $user->unreadNotifications()->count() : 0,
            ]);
        });
    }
}
