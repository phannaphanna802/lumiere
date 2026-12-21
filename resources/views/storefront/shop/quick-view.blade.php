{{-- HTML fragment for the quick-view modal --}}
<div class="grid md:grid-cols-2">
    <div class="aspect-square bg-cream md:aspect-auto md:min-h-[32rem]">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="size-full object-cover" width="800" height="800">
    </div>
    <div class="p-7 sm:p-10">
        <p class="eyebrow" data-stagger>{{ $product->category?->name }}</p>
        <h2 class="mt-3 font-serif text-4xl leading-tight" data-stagger>{{ $product->name }}</h2>
        @if ($product->rating_count > 0)
            <x-stars class="mt-3" :rating="$product->rating_avg" :count="$product->rating_count" data-stagger />
        @endif
        <p class="mt-5 text-sm leading-relaxed text-espresso-soft" data-stagger>{{ $product->short_description }}</p>

        @if ($product->skinTypes->isNotEmpty())
            <div class="mt-5 flex flex-wrap gap-2" data-stagger>
                @foreach ($product->skinTypes as $skinType)
                    <span class="chip">{{ $skinType->name }}</span>
                @endforeach
            </div>
        @endif

        <div class="mt-7 border-t border-line pt-7" data-stagger>
            @include('partials.purchase-form', ['product' => $product, 'context' => 'quick'])
        </div>

        <a href="{{ route('products.show', $product) }}" class="link mt-7" data-stagger>{{ __('View full details') }}</a>
    </div>
</div>
