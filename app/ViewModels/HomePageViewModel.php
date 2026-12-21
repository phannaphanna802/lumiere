<?php

namespace App\ViewModels;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Review;
use App\Repositories\ProductRepository;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;

/**
 * Gathers everything the homepage needs, so HomeController stays tiny and
 * the Blade view receives ready-to-render data.
 */
class HomePageViewModel implements Arrayable
{
    public function __construct(protected ProductRepository $products)
    {
    }

    public function hero(): ?Banner
    {
        return Banner::query()->active()->placement('hero')->first();
    }

    public function heroProduct(): ?Product
    {
        return Product::query()->active()->with('images')
            ->whereNotNull('model_type')
            ->orderByDesc('is_featured')->orderByDesc('sales_count')
            ->first();
    }

    public function collections(): Collection
    {
        return Concern::query()->where('is_featured', true)
            ->withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('sort_order')->limit(3)->get();
    }

    public function categories(): Collection
    {
        return Category::query()->active()->ordered()
            ->withCount(['products' => fn ($q) => $q->where('status', 'active')])
            ->get();
    }

    public function ingredients(): Collection
    {
        return Ingredient::query()->where('is_featured', true)->orderBy('name')->limit(4)->get();
    }

    public function testimonials(): Collection
    {
        return Review::query()->approved()->where('is_featured', true)
            ->with(['user:id,name', 'product:id,name,slug'])
            ->latest()->limit(6)->get();
    }

    /** Social gallery: the most recent product photographs. */
    public function gallery(): Collection
    {
        return Product::query()->active()->with('images')->latest('id')->limit(6)->get();
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'hero' => $this->hero(),
            'heroProduct' => $this->heroProduct(),
            'collections' => $this->collections(),
            'bestSellers' => $this->products->bestSellers(8),
            'categories' => $this->categories(),
            'story' => Banner::query()->active()->placement('story')->first(),
            'promo' => Banner::query()->active()->placement('promo')->first(),
            'ingredients' => $this->ingredients(),
            'testimonials' => $this->testimonials(),
            'gallery' => $this->gallery(),
        ];
    }
}
