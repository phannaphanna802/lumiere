<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogger;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(protected MediaService $media, protected ActivityLogger $activity)
    {
    }

    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('products')->ordered()->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true, 'sort_order' => 0])]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($this->payload($request, new Category));
        $this->activity->log('category.created', "Category \"{$category->name}\" created", $category);

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($this->payload($request, $category));
        $this->activity->log('category.updated', "Category \"{$category->name}\" updated", $category);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Products must be moved first - protects the catalog from orphaned products.
        if ($category->products()->exists()) {
            return back()->with('error', 'Move or delete the products of this category before deleting it.');
        }

        $category->delete();
        $this->activity->log('category.deleted', "Category \"{$category->name}\" deleted", $category);

        return back()->with('success', 'Category deleted.');
    }

    /** @return array<string, mixed> */
    protected function payload(CategoryRequest $request, Category $category): array
    {
        $data = $request->safe()->except('image');
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name'], $category->id);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['image'] = $this->media->replaceImage($request->file('image'), $category->image, 'categories');

        return $data;
    }

    protected function uniqueSlug(string $value, ?int $ignoreId): string
    {
        $base = Str::slug($value) ?: 'category';
        $slug = $base;
        $i = 2;

        while (Category::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
