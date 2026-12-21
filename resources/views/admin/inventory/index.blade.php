@extends('layouts.admin')

@section('title', 'Inventory')
@section('subtitle', $lowCount ? $lowCount.' '.Str::plural('product', $lowCount).' at or below the low-stock threshold' : 'All products are well stocked')

@section('actions')
    <a href="{{ route('admin.inventory.history') }}" class="a-btn"><x-icon name="clock" size="15" /> Stock history</a>
@endsection

@php
    // Re-open the adjustment form that failed validation.
    $failedKey = $errors->any() ? (old('variant_id') ? 'v'.old('variant_id') : 'p'.old('product_id')) : null;
@endphp

@section('content')
    @if ($lowCount)
        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[0.84rem] text-amber-900">
            <x-icon name="alert" size="17" />
            <p class="flex-1"><strong>Low stock alert:</strong> {{ $lowCount }} {{ Str::plural('product', $lowCount) }} need restocking.</p>
            <a href="{{ route('admin.inventory.index', ['filter' => 'low']) }}" class="a-btn a-btn-sm">Show them</a>
        </div>
    @endif

    <div class="a-card" x-data="{ open: @js($failedKey) }">
        <form method="GET" action="{{ route('admin.inventory.index') }}" class="grid grid-cols-1 gap-3 border-b border-line p-4 sm:grid-cols-[1fr_12rem_auto]">
            <x-admin.field name="q" type="search" :value="$filters['q'] ?? ''" placeholder="Search by name or SKU…" aria-label="Search products" />
            <x-admin.field name="filter" :options="['low' => 'Low stock', 'out' => 'Out of stock']" :value="$filters['filter'] ?? ''" placeholder="All stock levels" aria-label="Stock level" />
            <div class="flex gap-2">
                <button type="submit" class="a-btn"><x-icon name="filter" size="15" /> Filter</button>
                @if (array_filter($filters))
                    <a href="{{ route('admin.inventory.index') }}" class="a-btn a-btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>Product</th><th>SKU</th><th class="text-right">In stock</th><th class="text-right">Alert at</th><th>Level</th><th class="w-44"><span class="sr-only">Actions</span></th></tr></thead>
                @forelse ($products as $product)
                    @php
                        // One row per sellable unit: the product itself, or each of its variants.
                        $rows = $product->hasVariants()
                            ? $product->variants->map(fn ($v) => ['key' => 'v'.$v->id, 'variant' => $v, 'label' => $v->name, 'sku' => $v->sku, 'stock' => $v->stock])
                            : collect([['key' => 'p'.$product->id, 'variant' => null, 'label' => null, 'sku' => $product->sku, 'stock' => $product->stock]]);
                    @endphp
                    <tbody class="border-b border-line last:border-b-0">
                        @foreach ($rows as $row)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        @if ($loop->first)
                                            <img src="{{ $product->image_url }}" alt="" class="a-thumb" loading="lazy">
                                        @else
                                            <span class="size-10 shrink-0"></span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="max-w-64 truncate font-medium">{{ $product->name }}</p>
                                            <p class="text-xs text-ink-faint">{{ $row['label'] ? 'Variant: '.$row['label'] : $product->category?->name }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="font-mono text-xs text-ink-soft">{{ $row['sku'] }}</td>
                                <td class="text-right text-base font-semibold">{{ $row['stock'] }}</td>
                                <td class="text-right text-ink-soft">{{ $product->low_stock_threshold }}</td>
                                <td>
                                    @if ($row['stock'] <= 0)
                                        <x-badge color="red">Out of stock</x-badge>
                                    @elseif ($row['stock'] <= $product->low_stock_threshold)
                                        <x-badge color="amber">Low</x-badge>
                                    @else
                                        <x-badge color="green">OK</x-badge>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" class="a-btn a-btn-sm" @click="open = open === '{{ $row['key'] }}' ? null : '{{ $row['key'] }}'" :aria-expanded="open === '{{ $row['key'] }}'">Adjust</button>
                                        @if ($loop->first)
                                            <a href="{{ route('admin.inventory.history', ['product' => $product->id]) }}" class="a-icon-btn" title="Stock history" aria-label="Stock history of {{ $product->name }}"><x-icon name="clock" size="16" /></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            <tr x-cloak x-show="open === '{{ $row['key'] }}'" class="!bg-stone-50/70">
                                <td colspan="6">
                                    @php $mine = $failedKey === $row['key']; @endphp
                                    <form method="POST" action="{{ route('admin.inventory.adjust') }}" class="grid grid-cols-1 items-end gap-3 py-2 sm:grid-cols-[11rem_8rem_1fr_auto]">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        @if ($row['variant'])
                                            <input type="hidden" name="variant_id" value="{{ $row['variant']->id }}">
                                        @endif
                                        <div>
                                            <label for="mode-{{ $row['key'] }}" class="a-label">Action</label>
                                            <select id="mode-{{ $row['key'] }}" name="mode" class="a-input">
                                                <option value="add" @selected($mine && old('mode') === 'add')>Add stock (restock)</option>
                                                <option value="remove" @selected($mine && old('mode') === 'remove')>Remove stock</option>
                                                <option value="set" @selected($mine && old('mode') === 'set')>Set exact count</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="qty-{{ $row['key'] }}" class="a-label">Quantity</label>
                                            <input id="qty-{{ $row['key'] }}" type="number" name="quantity" min="0" max="1000000" step="1" required value="{{ $mine ? old('quantity') : '' }}" class="a-input">
                                        </div>
                                        <div>
                                            <label for="note-{{ $row['key'] }}" class="a-label">Reason <span class="text-rose-600" aria-hidden="true">*</span></label>
                                            <input id="note-{{ $row['key'] }}" type="text" name="note" maxlength="300" required value="{{ $mine ? old('note') : '' }}" placeholder="e.g. Supplier delivery, damaged units, stock count" class="a-input">
                                        </div>
                                        <button type="submit" class="a-btn a-btn-primary">Save</button>
                                        @if ($mine)
                                            <p class="a-error sm:col-span-4">{{ $errors->first() }}</p>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @empty
                    <tbody><tr><td colspan="6"><x-admin.empty icon="cube" title="No products found" /></td></tr></tbody>
                @endforelse
            </table>
        </div>
        {{ $products->links('admin.partials.pagination') }}
    </div>

    <p class="mt-3 text-xs text-ink-faint">Stock can never go below zero. Every change is recorded in the stock history with the user and the reason.</p>
@endsection
