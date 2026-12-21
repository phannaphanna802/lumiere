{{-- HTML fragment for the slide-over mini cart --}}
@if ($summary->isEmpty())
    <div class="flex flex-1 flex-col items-center justify-center px-8 text-center">
        <span class="grid size-20 place-items-center rounded-full bg-cream text-champagne-deep"><x-icon name="bag" :size="28" /></span>
        <p class="mt-6 font-serif text-3xl">{{ __('Your bag is empty') }}</p>
        <p class="mt-2 text-sm text-espresso-soft">{{ __('Discover formulas made for your skin.') }}</p>
        <a href="{{ route('shop.index') }}" class="btn btn-primary mt-8">{{ __('Shop the collection') }}</a>
    </div>
@else
    @include('partials.free-shipping', ['class' => 'border-b border-line px-6 py-5'])

    <ul class="min-h-0 flex-1 divide-y divide-line overflow-y-auto px-6">
        @foreach ($summary->items as $item)
            <li class="flex gap-4 py-5">
                <a href="{{ route('products.show', $item->product) }}" class="size-24 shrink-0 overflow-hidden rounded-2xl bg-cream">
                    <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" class="size-full object-cover" width="96" height="96">
                </a>
                <div class="flex min-w-0 flex-1 flex-col">
                    <div class="flex justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('products.show', $item->product) }}" class="block truncate font-serif text-xl leading-tight">{{ $item->product->name }}</a>
                            @if ($item->variant)
                                <p class="text-xs text-espresso-soft">{{ $item->variant->name }}</p>
                            @endif
                        </div>
                        <p class="shrink-0 text-sm">{{ money($item->lineTotalCents() / 100) }}</p>
                    </div>
                    <div class="mt-auto flex items-center justify-between pt-3">
                        <div class="inline-flex h-9 items-center rounded-full border border-line bg-white">
                            <form method="POST" action="{{ route('cart.update', $item) }}" @submit.prevent="$store.cart.submit($event.target, { openDrawer: false })">
                                @csrf @method('PATCH')
                                <input type="hidden" name="quantity" value="{{ $item->quantity - 1 }}">
                                <button type="submit" class="grid size-9 place-items-center rounded-full" aria-label="{{ __('Decrease quantity of :product', ['product' => $item->product->name]) }}"><x-icon name="minus" :size="13" /></button>
                            </form>
                            <span class="w-7 text-center text-sm" aria-label="{{ __('Quantity') }}">{{ $item->quantity }}</span>
                            <form method="POST" action="{{ route('cart.update', $item) }}" @submit.prevent="$store.cart.submit($event.target, { openDrawer: false })">
                                @csrf @method('PATCH')
                                <input type="hidden" name="quantity" value="{{ $item->quantity + 1 }}">
                                <button type="submit" class="grid size-9 place-items-center rounded-full disabled:opacity-30" aria-label="{{ __('Increase quantity of :product', ['product' => $item->product->name]) }}"
                                    @disabled($item->quantity >= min($item->availableStock(), config('shop.max_quantity_per_item')))><x-icon name="plus" :size="13" /></button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('cart.destroy', $item) }}" @submit.prevent="$store.cart.submit($event.target, { openDrawer: false })">
                            @csrf @method('DELETE')
                            <button type="submit" class="min-h-9 text-xs text-espresso-soft underline underline-offset-4 hover:text-espresso">{{ __('Remove') }}</button>
                        </form>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>

    <div class="shrink-0 border-t border-line bg-white px-6 py-6">
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-espresso-soft">{{ __('Subtotal') }}</dt><dd>{{ money($summary->subtotal()) }}</dd></div>
            @if ($summary->discountCents > 0)
                <div class="flex justify-between text-sage-deep"><dt>{{ __('Discount') }} ({{ $summary->coupon?->code }})</dt><dd>−{{ money($summary->discount()) }}</dd></div>
            @endif
        </dl>
        <p class="mt-2 text-xs text-espresso-soft">{{ __('Delivery is calculated at checkout.') }}</p>
        <div class="mt-5 grid gap-2.5">
            <a href="{{ route('checkout.show') }}" class="btn btn-primary btn-block">{{ __('Checkout') }} · {{ money(max(0, $summary->subtotalCents - $summary->discountCents) / 100) }}</a>
            <a href="{{ route('cart.index') }}" class="btn btn-outline btn-block">{{ __('View bag') }}</a>
        </div>
    </div>
@endif
