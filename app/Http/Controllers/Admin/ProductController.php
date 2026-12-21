<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SkinType;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(protected ProductService $products)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'max:20'],
        ]);

        $products = Product::query()
            ->with(['images', 'category', 'variants'])
            ->when($filters['q'] ?? null, function ($query, $q) {
                $term = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('sku', 'like', $term));
            })
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::query()->ordered()->get(['id', 'name']),
            'statuses' => ProductStatus::cases(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product([
            'status' => ProductStatus::Draft, 'low_stock_threshold' => 5, 'model_color' => '#D6C2A2',
        ])));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated(), $request->file('images', []), $request->user());

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product created.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', $this->formData($product->load(['images', 'variants', 'ingredients', 'skinTypes', 'concerns'])));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update($product, $request->validated(), $request->file('images', []), $request->user());

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product updated.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->products->delete($product, $request->user());

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $this->products->deleteImage($image);

        return back()->with('success', 'Image removed.');
    }

    public function primaryImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $this->products->setPrimaryImage($image);

        return back()->with('success', 'Primary image updated.');
    }

    /** @return array<string, mixed> */
    protected function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::query()->ordered()->get(['id', 'name']),
            'ingredients' => Ingredient::orderBy('name')->get(['id', 'name']),
            'skinTypes' => SkinType::orderBy('name')->get(['id', 'name']),
            'concerns' => Concern::orderBy('name')->get(['id', 'name']),
            'statuses' => ProductStatus::cases(),
            'modelTypes' => config('shop.model_types'),
        ];
    }
}
