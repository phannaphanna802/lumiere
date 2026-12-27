<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel  -  URL prefix "/admin", route names "admin.*"
|--------------------------------------------------------------------------
| Layer 1: "admin" middleware (EnsureStaff)  => only active users holding a role.
| Layer 2: "can:<permission>" middleware     => only the modules the role allows.
| Layer 3: policies / Form Request authorize() for record level rules.
*/

Route::get('/login', [Admin\Auth\LoginController::class, 'create'])->name('login');
Route::post('/login', [Admin\Auth\LoginController::class, 'store'])->name('login.store');

Route::middleware('admin')->group(function () {
    Route::post('/logout', [Admin\Auth\LoginController::class, 'destroy'])->name('logout');

    /* Available to every staff member */
    Route::get('/search', Admin\SearchController::class)->name('search');
    Route::get('/notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}/open', [Admin\NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [Admin\NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::put('/my-password', [Admin\SettingController::class, 'updatePassword'])->middleware('throttle:forms')->name('password.update');
    Route::view('/my-account', 'admin.settings.account')->name('account');

    Route::get('/', Admin\DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');
    Route::get('/ai-support', [Admin\AiSupportController::class, 'edit'])->middleware('can:settings.manage')->name('ai-support.edit');
    Route::put('/ai-support', [Admin\AiSupportController::class, 'update'])->middleware(['can:settings.manage', 'throttle:forms'])->name('ai-support.update');

    /* Catalog */
    Route::middleware('can:products.manage')->group(function () {
        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::delete('products/{product}/images/{image}', [Admin\ProductController::class, 'destroyImage'])->name('products.images.destroy');
        Route::patch('products/{product}/images/{image}/primary', [Admin\ProductController::class, 'primaryImage'])->name('products.images.primary');
    });

    Route::middleware('can:categories.manage')->group(function () {
        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::get('attributes/{type}', [Admin\AttributeController::class, 'index'])->name('attributes.index');
        Route::post('attributes/{type}', [Admin\AttributeController::class, 'store'])->name('attributes.store');
        Route::put('attributes/{type}/{id}', [Admin\AttributeController::class, 'update'])->whereNumber('id')->name('attributes.update');
        Route::delete('attributes/{type}/{id}', [Admin\AttributeController::class, 'destroy'])->whereNumber('id')->name('attributes.destroy');
    });

    Route::middleware('can:inventory.manage')->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [Admin\InventoryController::class, 'index'])->name('index');
        Route::post('/adjust', [Admin\InventoryController::class, 'adjust'])->name('adjust');
        Route::get('/history', [Admin\InventoryController::class, 'history'])->name('history');
    });

    /* Sales */
    Route::middleware('can:orders.manage')->prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [Admin\OrderController::class, 'index'])->name('index');
        Route::get('/{order:id}', [Admin\OrderController::class, 'show'])->name('show');
        Route::patch('/{order:id}/status', [Admin\OrderController::class, 'updateStatus'])->name('status');
        Route::post('/{order:id}/payment/verify', [Admin\OrderController::class, 'verifyPayment'])->name('payment.verify');
        Route::post('/{order:id}/payment/reject', [Admin\OrderController::class, 'rejectPayment'])->name('payment.reject');
        Route::get('/{order:id}/payment/proof', [Admin\OrderController::class, 'paymentProof'])->name('payment.proof');
    });

    Route::middleware('can:customers.manage')->prefix('customers')->name('customers.')->group(function () {
        Route::get('/', [Admin\CustomerController::class, 'index'])->name('index');
        Route::get('/{customer}', [Admin\CustomerController::class, 'show'])->name('show');
        Route::patch('/{customer}/status', [Admin\CustomerController::class, 'toggleStatus'])->name('status');
    });

    Route::resource('coupons', Admin\CouponController::class)->except('show')->middleware('can:coupons.manage');

    Route::middleware('can:reviews.manage')->prefix('reviews')->name('reviews.')->group(function () {
        Route::get('/', [Admin\ReviewController::class, 'index'])->name('index');
        Route::patch('/{review}', [Admin\ReviewController::class, 'update'])->name('update');
        Route::patch('/{review}/feature', [Admin\ReviewController::class, 'feature'])->name('feature');
        Route::delete('/{review}', [Admin\ReviewController::class, 'destroy'])->name('destroy');
    });

    /* Content */
    Route::middleware('can:content.manage')->group(function () {
        Route::resource('banners', Admin\BannerController::class)->except('show');
        Route::resource('faqs', Admin\FaqController::class)->except('show');

        Route::get('pages', [Admin\ContentController::class, 'pages'])->name('pages.index');
        Route::get('pages/{page}/edit', [Admin\ContentController::class, 'editPage'])->name('pages.edit');
        Route::put('pages/{page}', [Admin\ContentController::class, 'updatePage'])->name('pages.update');

        Route::get('contact-information', [Admin\ContentController::class, 'contact'])->name('contact.edit');
        Route::put('contact-information', [Admin\ContentController::class, 'updateContact'])->name('contact.update');

        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
        Route::patch('messages/{message}', [Admin\MessageController::class, 'update'])->name('messages.update');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');

        Route::get('subscribers', [Admin\MessageController::class, 'subscribers'])->name('subscribers.index');
        Route::get('subscribers/export', [Admin\MessageController::class, 'exportSubscribers'])->name('subscribers.export');
        Route::delete('subscribers/{subscriber}', [Admin\MessageController::class, 'destroySubscriber'])->name('subscribers.destroy');
    });

    /* Insights */
    Route::middleware('can:reports.view')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [Admin\ReportController::class, 'index'])->name('index');
        Route::get('/export/{report}', [Admin\ReportController::class, 'export'])->whereIn('report', ['sales', 'products', 'customers'])->name('export');
    });

    /* System */
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('can:users.manage')->group(function () {
        Route::resource('users', Admin\UserController::class)->except('show');
        Route::get('roles', [Admin\RoleController::class, 'index'])->name('roles.index');
        Route::put('roles/{role}', [Admin\RoleController::class, 'update'])->name('roles.update');
        Route::get('activity', Admin\ActivityController::class)->name('activity');
    });
});
