@props(['product', 'size' => 'base'])
@php
    $hasVariants = $product->hasVariants();
    $prices = $hasVariants ? $product->variants->where('is_active', true)->map(fn ($v) => (float) $v->effective_price) : collect();
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-baseline gap-2 '.($size === 'lg' ? 'text-2xl' : 'text-[0.95rem]')]) }}>
    @if ($hasVariants && $prices->min() !== $prices->max())
        <span>From {{ money($prices->min()) }}</span>
    @elseif ($hasVariants)
        <span>{{ money($prices->min()) }}</span>
    @elseif ($product->is_on_sale)
        <span class="text-champagne-deep">{{ money($product->sale_price) }}</span>
        <s class="text-[0.85em] text-espresso-soft/70">{{ money($product->price) }}</s>
    @else
        <span>{{ money($product->price) }}</span>
    @endif
</span>
