@props(['product', 'eager' => false])
@php
    $inWishlist = app(\App\Services\WishlistService::class)->has($product);
    $hasVariants = $product->hasVariants();
@endphp
<article {{ $attributes->merge(['class' => 'product-card group relative flex flex-col']) }}>
    <div class="product-media relative aspect-[4/5] overflow-hidden rounded-[1.75rem] bg-cream">
        <a href="{{ route('products.show', $product) }}" class="block size-full" aria-label="{{ $product->name }}">
            <img class="img-main size-full object-cover" src="{{ $product->image_url }}" alt="{{ $product->name }}"
                width="800" height="1000" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async">
        </a>

        <div class="pointer-events-none absolute left-4 top-4 flex flex-col items-start gap-2">
            @if (! $product->in_stock)
                <span class="tag bg-espresso text-ivory">Sold out</span>
            @elseif ($product->is_on_sale && ! $hasVariants)
                <span class="tag bg-white text-[#9a4a35]">−{{ $product->discount_percent }}%</span>
            @elseif ($product->is_featured)
                <span class="tag bg-white/90 text-espresso">Signature</span>
            @endif
            @if ($product->has3dModel())
                <span class="tag gap-1.5 bg-white/90 text-espresso"><x-icon name="cube" :size="12" /> 3D</span>
            @endif
        </div>

        <button type="button"
            x-data="wishlist(@js($inWishlist), '{{ route('wishlist.toggle', $product->id) }}', '{{ route('login') }}')"
            @click="toggle()" :disabled="busy"
            :aria-pressed="active.toString()" aria-label="Save {{ $product->name }} to wishlist"
            class="absolute right-4 top-4 grid size-10 place-items-center rounded-full bg-white/90 text-espresso backdrop-blur transition hover:bg-white">
            <svg width="17" height="17" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" :fill="active ? 'currentColor' : 'none'" fill="{{ $inWishlist ? 'currentColor' : 'none' }}" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        </button>

        <div class="product-actions absolute inset-x-3 bottom-3 flex gap-2 sm:inset-x-4 sm:bottom-4">
            @if ($product->in_stock && ! $hasVariants)
                <form method="POST" action="{{ route('cart.store') }}" class="flex-1" x-data @submit.prevent="$store.cart.submit($event.target)">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn btn-light btn-sm btn-block whitespace-nowrap shadow-soft max-sm:!px-2 max-sm:!tracking-[0.14em]">Add to bag</button>
                </form>
            @else
                <a href="{{ route('products.show', $product) }}" class="btn btn-light btn-sm flex-1 whitespace-nowrap shadow-soft max-sm:!px-2 max-sm:!tracking-[0.14em]">{{ $product->in_stock ? 'Choose size' : 'View details' }}</a>
            @endif
            <button type="button" x-data @click="$store.quickView.show('{{ route('shop.quick-view', $product) }}')"
                class="hidden size-10 shrink-0 place-items-center rounded-full bg-white text-espresso shadow-soft transition hover:bg-espresso hover:text-ivory sm:grid"
                aria-label="Quick view {{ $product->name }}">
                <x-icon name="eye" :size="16" />
            </button>
        </div>
    </div>

    <div class="mt-5 flex min-w-0 flex-1 flex-col px-1">
        <p class="text-[0.65rem] uppercase tracking-[0.24em] text-espresso-soft">{{ $product->category?->name }}</p>
        <h3 class="mt-1.5 font-serif text-xl leading-tight sm:text-[1.45rem]">
            <a href="{{ route('products.show', $product) }}" class="transition-colors hover:text-champagne-deep">{{ $product->name }}</a>
        </h3>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
            <x-price :product="$product" />
            @if ($product->rating_count > 0)
                <x-stars :rating="$product->rating_avg" :count="$product->rating_count" />
            @endif
        </div>
    </div>
</article>
