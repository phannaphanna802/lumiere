<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Auth;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Storefront;
use App\Models\Page;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront (public)
|--------------------------------------------------------------------------
*/

Route::post('/locale', LocaleController::class)->name('locale.update');

Route::get('/', Storefront\HomeController::class)->name('home');

Route::get('/shop', [Storefront\ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/quick-view/{product:slug}', [Storefront\ShopController::class, 'quickView'])->name('shop.quick-view');
Route::get('/products/{product:slug}', [Storefront\ProductController::class, 'show'])->name('products.show');

Route::get('/about', [Storefront\PageController::class, 'about'])->name('about');
Route::get('/faq', [Storefront\PageController::class, 'faq'])->name('faq');
Route::get('/contact', [Storefront\PageController::class, 'contact'])->name('contact');
Route::post('/contact', [Storefront\PageController::class, 'sendContact'])->middleware('throttle:forms')->name('contact.send');
Route::post('/support/chat', Storefront\SupportChatController::class)->middleware('throttle:ai-chat')->name('support.chat');

Route::post('/newsletter', [Storefront\NewsletterController::class, 'store'])->middleware('throttle:forms')->name('newsletter.store');
Route::get('/newsletter/unsubscribe/{token}', [Storefront\NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');

/* Cart (guests and customers) */
Route::prefix('cart')->name('cart.')->middleware('throttle:cart')->group(function () {
    Route::get('/', [Storefront\CartController::class, 'index'])->name('index');
    Route::get('/drawer', [Storefront\CartController::class, 'drawer'])->name('drawer');
    Route::post('/', [Storefront\CartController::class, 'store'])->name('store');
    Route::patch('/items/{item}', [Storefront\CartController::class, 'update'])->name('update');
    Route::delete('/items/{item}', [Storefront\CartController::class, 'destroy'])->name('destroy');
    Route::post('/coupon', [Storefront\CartController::class, 'applyCoupon'])->middleware('throttle:coupon')->name('coupon.apply');
    Route::delete('/coupon', [Storefront\CartController::class, 'removeCoupon'])->name('coupon.remove');
});

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/register', [Auth\RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [Auth\RegisteredUserController::class, 'store'])->middleware('throttle:forms');

    Route::get('/login', [Auth\AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [Auth\AuthenticatedSessionController::class, 'store']);

    Route::get('/forgot-password', [Auth\PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [Auth\PasswordResetLinkController::class, 'store'])->middleware('throttle:forms')->name('password.email');

    Route::get('/reset-password/{token}', [Auth\NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [Auth\NewPasswordController::class, 'store'])->middleware('throttle:forms')->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [Auth\AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/verify-email', [Auth\EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [Auth\EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [Auth\EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');

    /*
    |----------------------------------------------------------------------
    | Customer-only actions
    |----------------------------------------------------------------------
    */

    Route::post('/wishlist/{product}', [Storefront\WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::post('/products/{product:slug}/reviews', [Storefront\ReviewController::class, 'store'])
        ->middleware('throttle:forms')->name('reviews.store');

    Route::middleware('verified.shop')->group(function () {
        Route::get('/checkout', [Storefront\CheckoutController::class, 'show'])->name('checkout.show');
        Route::post('/checkout', [Storefront\CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
    });
    Route::get('/checkout/confirmation/{order}', [Storefront\CheckoutController::class, 'confirmation'])->name('checkout.confirmation');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', Account\DashboardController::class)->name('dashboard');

        Route::get('/profile', [Account\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [Account\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/password', [Account\ProfileController::class, 'updatePassword'])->middleware('throttle:forms')->name('password.update');

        Route::get('/orders', [Account\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Account\OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/cancel', [Account\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/return', [Account\OrderController::class, 'requestReturn'])->name('orders.return');
        Route::post('/orders/{order}/payment-proof', [Account\OrderController::class, 'submitPaymentProof'])
            ->middleware('throttle:forms')->name('orders.payment-proof');

        Route::resource('addresses', Account\AddressController::class)->except('show');

        Route::get('/wishlist', Account\WishlistController::class)->name('wishlist');
        Route::get('/reviews', [Account\ReviewController::class, 'index'])->name('reviews.index');
        Route::delete('/reviews/{review}', [Account\ReviewController::class, 'destroy'])->name('reviews.destroy');
    });
});

/* CMS pages - keep last: /privacy-policy, /terms-and-conditions, /shipping-policy, /return-policy */
Route::get('/{slug}', [Storefront\PageController::class, 'show'])
    ->whereIn('slug', Page::SLUGS)
    ->name('pages.show');
