{{-- Server-calculated totals of a CartSummary --}}
<dl class="space-y-3 text-sm">
    <div class="flex justify-between"><dt class="text-espresso-soft">{{ __('Subtotal') }} ({{ $summary->itemCount() }} {{ $summary->itemCount() === 1 ? __('item') : __('items') }})</dt><dd>{{ money($summary->subtotal()) }}</dd></div>
    @if ($summary->discountCents > 0)
        <div class="flex justify-between text-sage-deep"><dt>{{ __('Discount') }} · {{ $summary->coupon?->code }}</dt><dd>−{{ money($summary->discount()) }}</dd></div>
    @endif
    <div class="flex justify-between"><dt class="text-espresso-soft">{{ __('Delivery') }}</dt><dd>{{ $summary->shippingCents > 0 ? money($summary->shipping()) : __('Free') }}</dd></div>
    <div class="flex items-baseline justify-between border-t border-line pt-4"><dt class="font-serif text-2xl">{{ __('Total') }}</dt><dd class="font-serif text-3xl">{{ money($summary->total()) }}</dd></div>
</dl>
