<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Global search in the admin top bar. Each section only shows up when the
 * user holds the permission of that module.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $q = trim((string) $request->validate(['q' => ['nullable', 'string', 'max:80']])['q'] ?? '');
        $term = '%'.addcslashes($q, '%_\\').'%';
        $user = $request->user();
        $hasQuery = mb_strlen($q) >= 2;

        return view('admin.search', [
            'q' => $q,
            'products' => $hasQuery && $user->can('products.manage')
                ? Product::query()->with('images')->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('sku', 'like', $term))->limit(8)->get()
                : collect(),
            'orders' => $hasQuery && $user->can('orders.manage')
                ? Order::query()->where(fn ($w) => $w->where('order_number', 'like', $term)->orWhere('customer_name', 'like', $term)->orWhere('customer_email', 'like', $term))->latest('id')->limit(8)->get()
                : collect(),
            'customers' => $hasQuery && $user->can('customers.manage')
                ? User::query()->customers()->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term))->limit(8)->get()
                : collect(),
        ]);
    }
}
