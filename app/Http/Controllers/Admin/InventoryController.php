<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InventoryMovementType;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockAdjustmentRequest;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ActivityLogger;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'filter' => ['nullable', 'in:low,out'],
        ]);

        $products = Product::query()
            ->with(['images', 'variants', 'category'])
            ->when($filters['q'] ?? null, function ($query, $q) {
                $term = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('sku', 'like', $term));
            })
            ->when(($filters['filter'] ?? null) === 'low', fn ($query) => $query->lowStock())
            ->when(($filters['filter'] ?? null) === 'out', fn ($query) => $query->outOfStock())
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.inventory.index', [
            'products' => $products,
            'filters' => $filters,
            'lowCount' => Product::query()->lowStock()->count(),
        ]);
    }

    public function adjust(StockAdjustmentRequest $request, InventoryService $inventory, ActivityLogger $activity): RedirectResponse
    {
        $product = Product::findOrFail($request->integer('product_id'));
        $variant = $request->filled('variant_id')
            ? ProductVariant::where('product_id', $product->id)->findOrFail($request->integer('variant_id'))
            : null;

        $quantity = $request->integer('quantity');
        $note = $request->validated('note');
        $user = $request->user();

        try {
            match ($request->validated('mode')) {
                'add' => $inventory->add($product, $variant, $quantity, InventoryMovementType::Restock, null, $user, $note),
                'remove' => $inventory->remove($product, $variant, $quantity, InventoryMovementType::Adjustment, null, $user, $note),
                'set' => $inventory->setStock($product, $variant, $quantity, $user, $note),
            };
        } catch (InsufficientStockException $e) {
            // Removing more than what is in stock is refused: stock can never be negative.
            return back()->with('error', $e->getMessage());
        }

        $activity->log('inventory.adjusted', "Stock of \"{$product->name}\" adjusted ({$request->validated('mode')} {$quantity})", $product, ['note' => $note]);

        return back()->with('success', 'Stock updated.');
    }

    public function history(Request $request): View
    {
        $filters = $request->validate(['product' => ['nullable', 'integer']]);

        return view('admin.inventory.history', [
            'movements' => InventoryMovement::query()
                ->with(['product:id,name,sku', 'variant:id,name', 'user:id,name'])
                ->when($filters['product'] ?? null, fn ($query, $id) => $query->where('product_id', $id))
                ->latest('id')->paginate(25)->withQueryString(),
            'product' => ($filters['product'] ?? null) ? Product::withTrashed()->find($filters['product']) : null,
        ]);
    }
}
