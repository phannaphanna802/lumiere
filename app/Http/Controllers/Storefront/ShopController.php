<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ShopFilterRequest;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Product;
use App\Models\SkinType;
use App\Repositories\ProductRepository;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function __construct(protected ProductRepository $products)
    {
    }

    public function index(ShopFilterRequest $request): View
    {
        $filters = $request->validated();

        return view('storefront.shop.index', [
            'products' => $this->products->paginateForShop($filters, (int) config('shop.products_per_page')),
            'filters' => $filters,
            'categories' => Category::query()->active()->ordered()->get(['id', 'name', 'slug']),
            'skinTypes' => SkinType::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'concerns' => Concern::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']),
            'sorts' => ProductRepository::SORTS,
            'priceBounds' => $this->products->priceBounds(),
            'activeCategory' => filled($filters['category'] ?? null)
                ? Category::query()->active()->where('slug', $filters['category'])->first()
                : null,
        ]);
    }

    /** HTML fragment loaded into the quick-view modal (rendered by Blade, not JSON). */
    public function quickView(Product $product): View
    {
        abort_unless($product->status->value === 'active', 404);

        return view('storefront.shop.quick-view', [
            'product' => $product->load(['images', 'category', 'variants', 'skinTypes']),
        ]);
    }
}
