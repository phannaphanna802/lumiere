@extends('layouts.admin')

@php
    $editing = $product->exists;
    // Variant rows: what the user just submitted (validation error) or the stored variants.
    $variantRows = collect(old('variants', $product->variants->map(fn ($v) => [
        'id' => $v->id, 'name' => $v->name, 'sku' => $v->sku, 'price' => $v->price,
        'sale_price' => $v->sale_price, 'stock' => $v->stock, 'is_active' => $v->is_active ? 1 : 0,
    ])->all()))->map(fn ($row) => [
        'id' => $row['id'] ?? '', 'name' => $row['name'] ?? '', 'sku' => $row['sku'] ?? '', 'price' => $row['price'] ?? '',
        'sale_price' => $row['sale_price'] ?? '', 'stock' => $row['stock'] ?? 0, 'is_active' => (int) ($row['is_active'] ?? 0),
    ])->values();
    $selected = fn (string $field, $relation) => collect(old($field, $editing ? $relation->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    $selectedIngredients = $selected('ingredients', $product->ingredients);
    $selectedSkinTypes = $selected('skin_types', $product->skinTypes);
    $selectedConcerns = $selected('concerns', $product->concerns);
@endphp

@section('title', $editing ? 'Edit product' : 'New product')
@section('heading', $editing ? $product->name : 'New product')
@section('back')
    <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Products</a>
@endsection

@section('actions')
    @if ($editing && $product->status->value === 'active')
        <a href="{{ route('products.show', $product) }}" target="_blank" rel="noopener" class="a-btn"><x-icon name="external" size="15" /> View in store</a>
    @endif
    <button type="submit" form="product-form" class="a-btn a-btn-primary">{{ $editing ? 'Save changes' : 'Create product' }}</button>
@endsection

@section('content')
    <form id="product-form" method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}"
          class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-5 xl:col-span-2">
            <section class="a-card" x-data="slugger(@js(old('name', $product->name ?? '')), @js(old('slug', $product->slug ?? '')), @js($editing))">
                <div class="a-card-head"><h2 class="a-card-title">General</h2></div>
                <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-admin.field name="name" label="Product name" :value="$product->name" required maxlength="180" x-model="name" @input="sync()" />
                    </div>
                    <x-admin.field name="slug" label="URL slug" :value="$product->slug" maxlength="200" x-model="slug" @input="locked = true" hint="Leave empty to generate it from the name." />
                    <x-admin.field name="sku" label="SKU" :value="$product->sku" required maxlength="64" hint="Letters, numbers, dot, dash, underscore." />
                    <x-admin.field name="category_id" label="Category" :options="$categories->pluck('name', 'id')" :value="$product->category_id" placeholder="Choose a category" required />
                    <x-admin.field name="size_label" label="Size" :value="$product->size_label" maxlength="40" placeholder="e.g. 30 ml" />
                    <div class="sm:col-span-2">
                        <x-admin.field name="short_description" label="Short description" :value="$product->short_description" maxlength="300" hint="One sentence shown on product cards and at the top of the product page." />
                    </div>
                    <div class="sm:col-span-2">
                        <x-admin.field name="description" type="textarea" rows="6" label="Description" :value="$product->description" />
                    </div>
                </div>
            </section>

            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Details shown on the product page</h2></div>
                <div class="a-card-body grid grid-cols-1 gap-4">
                    <x-admin.field name="benefits" type="textarea" rows="4" label="Benefits" :value="is_array($product->benefits) ? implode(PHP_EOL, $product->benefits) : $product->benefits" hint="One benefit per line." />
                    <x-admin.field name="usage_instructions" type="textarea" rows="3" label="How to use" :value="$product->usage_instructions" />
                    <x-admin.field name="ingredients_list" type="textarea" rows="3" label="Full ingredient list (INCI)" :value="$product->ingredients_list" />
                </div>
            </section>

            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Price &amp; stock</h2></div>
                <div class="a-card-body grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <x-admin.field name="price" type="number" step="0.01" min="0.01" inputmode="decimal" label="Price ({{ setting('currency_symbol', '$') }})" :value="$product->price" required />
                    <x-admin.field name="sale_price" type="number" step="0.01" min="0.01" inputmode="decimal" label="Sale price" :value="$product->sale_price" hint="Optional, lower than the price." />
                    <x-admin.field name="stock" type="number" min="0" step="1" inputmode="numeric" label="Stock" :value="$product->stock ?? 0" required
                                   :hint="$editing ? 'A change is written to the inventory history.' : 'Opening stock.'" />
                    <x-admin.field name="low_stock_threshold" type="number" min="0" step="1" inputmode="numeric" label="Low stock alert at" :value="$product->low_stock_threshold" required />
                </div>
                <p class="border-t border-line px-5 py-3 text-xs text-ink-soft">
                    When a product has variants, customers buy a variant: the price and stock of each variant are used and the values above act as the default.
                </p>
            </section>

            {{-- Variants --}}
            <section class="a-card" x-data="repeater(@js($variantRows), { id: '', name: '', sku: '', price: '', sale_price: '', stock: 0, is_active: 1 })">
                <div class="a-card-head">
                    <div>
                        <h2 class="a-card-title">Variants</h2>
                        <p class="text-xs text-ink-soft">Optional — sizes such as 30 ml / 50 ml, each with its own SKU, price and stock.</p>
                    </div>
                    <button type="button" class="a-btn a-btn-sm" @click="add()"><x-icon name="plus" size="14" /> Add variant</button>
                </div>
                <div class="a-table-wrap" x-show="rows.length" x-cloak>
                    <table class="a-table">
                        <thead><tr><th>Name</th><th>SKU</th><th>Price</th><th>Sale price</th><th>Stock</th><th>Active</th><th><span class="sr-only">Remove</span></th></tr></thead>
                        <tbody>
                            <template x-for="(row, index) in rows" :key="row._key">
                                <tr>
                                    <td>
                                        <input type="hidden" :name="`variants[${index}][id]`" :value="row.id">
                                        <input type="text" class="a-input min-w-28" :name="`variants[${index}][name]`" x-model="row.name" maxlength="80" placeholder="50 ml" aria-label="Variant name">
                                    </td>
                                    <td><input type="text" class="a-input min-w-44" :name="`variants[${index}][sku]`" x-model="row.sku" maxlength="64" aria-label="Variant SKU"></td>
                                    <td><input type="number" step="0.01" min="0.01" class="a-input w-24" :name="`variants[${index}][price]`" x-model="row.price" aria-label="Variant price"></td>
                                    <td><input type="number" step="0.01" min="0.01" class="a-input w-24" :name="`variants[${index}][sale_price]`" x-model="row.sale_price" aria-label="Variant sale price"></td>
                                    <td><input type="number" step="1" min="0" class="a-input w-20" :name="`variants[${index}][stock]`" x-model="row.stock" aria-label="Variant stock"></td>
                                    <td>
                                        <input type="hidden" :name="`variants[${index}][is_active]`" :value="row.is_active ? 1 : 0">
                                        <input type="checkbox" role="switch" class="a-toggle" :checked="!!row.is_active" @change="row.is_active = $event.target.checked ? 1 : 0" aria-label="Variant is active">
                                    </td>
                                    <td class="text-right">
                                        <button type="button" class="a-icon-btn hover:!bg-rose-50 hover:!text-rose-700" @click="remove(row._key)" aria-label="Remove variant"><x-icon name="trash" size="16" /></button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p class="px-5 py-6 text-center text-xs text-ink-soft" x-show="!rows.length">This product has no variants.</p>
            </section>

            {{-- Images --}}
            <section class="a-card" x-data="imagePreview()">
                <div class="a-card-head">
                    <div>
                        <h2 class="a-card-title">Images</h2>
                        <p class="text-xs text-ink-soft">{{ strtoupper(str_replace(',', ', ', config('shop.uploads.image_mimes'))) }} · max {{ number_format(config('shop.uploads.image_max_kb') / 1024, 0) }} MB each · up to 8 per upload</p>
                    </div>
                </div>
                <div class="a-card-body space-y-4">
                    @if ($editing && $product->images->isNotEmpty())
                        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach ($product->images as $image)
                                <li class="group relative overflow-hidden rounded-lg border {{ $image->is_primary ? 'border-accent ring-2 ring-accent/30' : 'border-line' }}">
                                    <img src="{{ $image->url }}" alt="{{ $image->alt }}" class="aspect-square w-full object-cover" loading="lazy">
                                    @if ($image->is_primary)
                                        <span class="absolute left-2 top-2 rounded-full bg-brand px-2 py-0.5 text-[0.65rem] font-medium text-white">Primary</span>
                                    @endif
                                    <div class="flex items-center justify-between gap-1 border-t border-line bg-white p-1.5">
                                        @if (! $image->is_primary)
                                            <button type="submit" form="image-primary-{{ $image->id }}" class="a-btn a-btn-sm a-btn-ghost">Make primary</button>
                                        @else
                                            <span class="px-2 text-xs text-ink-faint">Shown first</span>
                                        @endif
                                        <button type="submit" form="image-delete-{{ $image->id }}" class="a-icon-btn hover:!bg-rose-50 hover:!text-rose-700" aria-label="Remove image"><x-icon name="trash" size="15" /></button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div>
                        <label for="f-images" class="a-label">{{ $editing ? 'Add images' : 'Upload images' }}</label>
                        <input id="f-images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="a-input" @change="pick($event)">
                        @foreach ($errors->get('images.*') as $messages)
                            <p class="a-error">{{ $messages[0] }}</p>
                        @endforeach
                        @error('images') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <ul class="grid grid-cols-3 gap-3 sm:grid-cols-6" x-show="previews.length" x-cloak>
                        <template x-for="url in previews" :key="url">
                            <li><img :src="url" alt="Selected image preview" class="aspect-square w-full rounded-lg border border-line object-cover"></li>
                        </template>
                    </ul>
                </div>
            </section>

            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Search engine listing</h2></div>
                <div class="a-card-body grid grid-cols-1 gap-4">
                    <x-admin.field name="meta_title" label="Meta title" :value="$product->meta_title" maxlength="255" hint="Defaults to the product name." />
                    <x-admin.field name="meta_description" type="textarea" rows="2" label="Meta description" :value="$product->meta_description" maxlength="300" />
                </div>
            </section>
        </div>

        {{-- Sidebar column --}}
        <div class="space-y-5">
            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Visibility</h2></div>
                <div class="a-card-body space-y-4">
                    <x-admin.field name="status" label="Status" :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])" :value="$product->status" required
                                   hint="Only active products are visible in the store." />
                    <x-admin.toggle name="is_featured" label="Featured product" :checked="$product->is_featured" hint="Shown in the homepage best-seller area." />
                </div>
            </section>

            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Homepage 3D visualization</h2></div>
                <div class="a-card-body space-y-4">
                    <x-admin.field name="model_type" label="Packaging shape" :options="$modelTypes" :value="$product->model_type" placeholder="No 3D model" hint="Optional. Used only in the homepage 3D visualization; product pages show uploaded photos." />
                    <div>
                        <label for="f-model_color" class="a-label">Visualization colour</label>
                        <input id="f-model_color" type="color" name="model_color" value="{{ old('model_color', $product->model_color ?: '#FFB703') }}" class="h-10 w-full cursor-pointer rounded-lg border border-line bg-white p-1">
                        @error('model_color') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            @foreach ([['ingredients', 'Key ingredients', $ingredients, $selectedIngredients], ['skin_types', 'Skin types', $skinTypes, $selectedSkinTypes], ['concerns', 'Concerns & collections', $concerns, $selectedConcerns]] as [$field, $title, $items, $chosen])
                <section class="a-card">
                    <div class="a-card-head"><h2 class="a-card-title">{{ $title }}</h2></div>
                    <fieldset class="a-card-body">
                        <legend class="sr-only">{{ $title }}</legend>
                        <div class="grid max-h-56 grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2 xl:grid-cols-1">
                            @forelse ($items as $item)
                                <label class="flex items-center gap-2.5 text-[0.84rem]">
                                    <input type="checkbox" name="{{ $field }}[]" value="{{ $item->id }}" class="a-check" @checked($chosen->contains($item->id))>
                                    {{ $item->name }}
                                </label>
                            @empty
                                <p class="text-xs text-ink-soft">None defined yet — add them under Catalog → Attributes.</p>
                            @endforelse
                        </div>
                        @error($field) <p class="a-error">{{ $message }}</p> @enderror
                    </fieldset>
                </section>
            @endforeach

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="a-btn a-btn-primary flex-1">{{ $editing ? 'Save changes' : 'Create product' }}</button>
                <a href="{{ route('admin.products.index') }}" class="a-btn">Cancel</a>
            </div>
        </div>
    </form>

    {{-- Image actions live in their own forms (HTML forms cannot be nested). --}}
    @if ($editing)
        @foreach ($product->images as $image)
            <form id="image-primary-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}" class="hidden">@csrf @method('PATCH')</form>
            <form id="image-delete-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" data-confirm="Remove this image?" class="hidden">@csrf @method('DELETE')</form>
        @endforeach

        <div class="mt-8 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50/60 px-5 py-4">
            <div>
                <p class="font-medium text-rose-900">Delete this product</p>
                <p class="text-xs text-rose-900/70">It disappears from the store. Existing orders keep their own copy of the name and price.</p>
            </div>
            <x-admin.delete :action="route('admin.products.destroy', $product)" :icon="false" label="Delete product" confirm="Delete this product?" />
        </div>
    @endif
@endsection
