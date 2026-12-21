@extends('layouts.admin')

@section('title', 'Products')
@section('subtitle', $products->total().' '.Str::plural('product', $products->total()).' in the catalog')

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="a-btn a-btn-primary"><x-icon name="plus" size="15" /> New product</a>
@endsection

@section('content')
    <div class="a-card">
        <form method="GET" action="{{ route('admin.products.index') }}" class="grid grid-cols-1 gap-3 border-b border-line p-4 sm:grid-cols-[1fr_12rem_10rem_auto]">
            <x-admin.field name="q" type="search" :value="$filters['q'] ?? ''" placeholder="Search by name or SKU…" aria-label="Search products" />
            <x-admin.field name="category" :options="$categories->pluck('name', 'id')" :value="$filters['category'] ?? ''" placeholder="All categories" aria-label="Category" />
            <x-admin.field name="status" :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])" :value="$filters['status'] ?? ''" placeholder="All statuses" aria-label="Status" />
            <div class="flex gap-2">
                <button type="submit" class="a-btn"><x-icon name="filter" size="15" /> Filter</button>
                @if (array_filter($filters))
                    <a href="{{ route('admin.products.index') }}" class="a-btn a-btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        <div class="a-table-wrap">
            <table class="a-table">
                <thead>
                    <tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="text-right">Sold</th><th class="w-24"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $product->image_url }}" alt="" class="a-thumb" loading="lazy">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="block max-w-64 truncate font-medium hover:underline">{{ $product->name }}</a>
                                        <span class="text-xs text-ink-faint">{{ $product->sku }}@if ($product->hasVariants()) · {{ $product->variants->count() }} variants @endif</span>
                                    </div>
                                    @if ($product->is_featured)
                                        <span title="Featured" class="text-accent"><x-icon name="star" size="14" /></span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $product->category?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap">
                                @if ($product->is_on_sale)
                                    <span class="font-medium">{{ money($product->sale_price) }}</span>
                                    <span class="ml-1 text-xs text-ink-faint line-through">{{ money($product->price) }}</span>
                                @else
                                    <span class="font-medium">{{ money($product->price) }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($product->available_stock <= 0)
                                    <x-badge color="red">Sold out</x-badge>
                                @elseif ($product->is_low_stock)
                                    <x-badge color="amber">{{ $product->available_stock }} · low</x-badge>
                                @else
                                    {{ $product->available_stock }}
                                @endif
                            </td>
                            <td><x-badge :color="$product->status->color()">{{ $product->status->label() }}</x-badge></td>
                            <td class="text-right">{{ $product->sales_count }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    @if ($product->status->value === 'active')
                                        <a href="{{ route('products.show', $product) }}" target="_blank" rel="noopener" class="a-icon-btn" title="View in store" aria-label="View in store"><x-icon name="external" size="16" /></a>
                                    @endif
                                    <a href="{{ route('admin.products.edit', $product) }}" class="a-icon-btn" title="Edit" aria-label="Edit {{ $product->name }}"><x-icon name="edit" size="16" /></a>
                                    <x-admin.delete :action="route('admin.products.destroy', $product)" confirm="Delete &quot;{{ $product->name }}&quot;? It disappears from the store; past orders keep their copy." />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-admin.empty icon="box" title="No products found">Try another search, or create your first product.</x-admin.empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $products->links('admin.partials.pagination') }}
    </div>
@endsection
