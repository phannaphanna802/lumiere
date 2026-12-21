{{--
    Add-to-bag form shared by the product page and the quick view.
    Only product_id / variant_id / quantity are sent: the server reads prices itself.
--}}
@php
    $variants = $product->variants->where('is_active', true)->values();
    $firstAvailable = $variants->firstWhere('stock', '>', 0) ?? $variants->first();
    $maxPerItem = (int) config('shop.max_quantity_per_item');
    $config = [
        'maxPerItem' => $maxPerItem,
        'variantId' => $firstAvailable?->id,
        'base' => [
            'stock' => (int) $product->stock,
            'price' => money($product->effective_price),
            'compare' => $product->is_on_sale ? money($product->price) : null,
            'low' => $product->stock > 0 && $product->stock <= $product->low_stock_threshold,
        ],
        'variants' => $variants->map(fn ($v) => [
            'id' => $v->id,
            'name' => $v->name,
            'stock' => (int) $v->stock,
            'price' => money($v->effective_price),
            'compare' => $v->is_on_sale ? money($v->price) : null,
            'low' => $v->stock > 0 && $v->stock <= $product->low_stock_threshold,
        ])->all(),
    ];
    $initial = $firstAvailable
        ? ['price' => money($firstAvailable->effective_price), 'compare' => $firstAvailable->is_on_sale ? money($firstAvailable->price) : null, 'stock' => (int) $firstAvailable->stock]
        : $config['base'];
@endphp
<div x-data="purchase(@js($config))" class="{{ $class ?? '' }}">
    <p class="flex items-baseline gap-3 text-2xl">
        <span x-text="current.price" @class(['text-champagne-deep' => $initial['compare']]) :class="current.compare && 'text-champagne-deep'">{{ $initial['price'] }}</span>
        <s class="text-base text-espresso-soft/70" x-show="current.compare" x-text="current.compare" @if (! $initial['compare']) style="display:none" @endif>{{ $initial['compare'] }}</s>
        @if ($product->size_label && $variants->isEmpty())
            <span class="text-sm text-espresso-soft">/ {{ $product->size_label }}</span>
        @endif
    </p>

    {{-- stock status --}}
    <p class="mt-4 flex items-center gap-2.5 text-sm" role="status">
        <template x-if="current.stock < 1"><span class="flex items-center gap-2.5 text-rose-700"><span class="size-2 rounded-full bg-rose-700"></span> {{ __('Out of stock') }}</span></template>
        <template x-if="current.stock > 0 && current.low"><span class="flex items-center gap-2.5 text-amber-800"><span class="size-2 rounded-full bg-amber-500"></span> <span x-text="@js(__('Only')) + ' ' + current.stock + ' ' + @js(__('left'))"></span></span></template>
        <template x-if="current.stock > 0 && !current.low"><span class="flex items-center gap-2.5 text-sage-deep"><span class="size-2 rounded-full bg-sage-deep"></span> {{ __('In stock, ready to ship') }}</span></template>
        <noscript>{{ $initial['stock'] > 0 ? __('In stock') : __('Out of stock') }}</noscript>
    </p>

    <form method="POST" action="{{ route('cart.store') }}" class="mt-7 space-y-6"
        @submit="if ($event.submitter?.name !== 'buy_now') { $event.preventDefault(); $store.cart.submit($event.target) }">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">

        @if ($variants->isNotEmpty())
            <fieldset>
                <legend class="field-label">{{ __('Size') }}</legend>
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($variants as $variant)
                        <label class="cursor-pointer">
                            <input type="radio" name="variant_id" value="{{ $variant->id }}" class="peer sr-only" @checked($variant->id === $firstAvailable?->id)
                                @change="select({{ $variant->id }})" @disabled($variant->stock < 1)>
                            <span class="inline-flex min-h-11 items-center rounded-full border border-line bg-white px-5 text-sm transition peer-checked:border-espresso peer-checked:bg-espresso peer-checked:text-ivory peer-disabled:cursor-not-allowed peer-disabled:line-through peer-disabled:opacity-40 peer-focus-visible:ring-2 peer-focus-visible:ring-champagne-deep">{{ $variant->name }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif

        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="qty-{{ $product->id }}-{{ $context ?? 'page' }}" class="field-label">{{ __('Quantity') }}</label>
                <div class="inline-flex h-12 items-center rounded-full border border-line bg-white">
                    <button type="button" class="grid size-12 place-items-center rounded-full disabled:opacity-30" @click="decrease()" :disabled="qty <= 1" aria-label="{{ __('Decrease quantity') }}"><x-icon name="minus" :size="15" /></button>
                    <input id="qty-{{ $product->id }}-{{ $context ?? 'page' }}" type="number" name="quantity" x-model.number="qty" value="1" min="1" max="{{ $maxPerItem }}" :max="maxQty" inputmode="numeric"
                        class="w-10 bg-transparent text-center text-sm [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none">
                    <button type="button" class="grid size-12 place-items-center rounded-full disabled:opacity-30" @click="increase()" :disabled="qty >= maxQty" aria-label="{{ __('Increase quantity') }}"><x-icon name="plus" :size="15" /></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary min-w-44 flex-1" :disabled="current.stock < 1" @disabled($initial['stock'] < 1)>
                <span x-text="current.stock < 1 ? @js(__('Sold out')) : @js(__('Add to bag'))">{{ $initial['stock'] < 1 ? __('Sold out') : __('Add to bag') }}</span>
            </button>
        </div>

        <button type="submit" name="buy_now" value="1" class="btn btn-outline btn-block" :disabled="current.stock < 1" @disabled($initial['stock'] < 1)>{{ __('Buy now') }}</button>
    </form>
</div>
