<a href="{{ route('account.orders.show', $order) }}" class="group flex flex-wrap items-center gap-5 rounded-3xl border border-line bg-white p-5 transition hover:border-champagne hover:shadow-soft sm:p-6">
    <div class="flex -space-x-4">
        @foreach ($order->items->take(3) as $item)
            <img src="{{ $item->image_url }}" alt="" class="size-16 rounded-2xl border-2 border-white object-cover" width="64" height="64" loading="lazy">
        @endforeach
        @if ($order->items->count() > 3)
            <span class="grid size-16 place-items-center rounded-2xl border-2 border-white bg-cream text-sm">+{{ $order->items->count() - 3 }}</span>
        @endif
    </div>
    <div class="min-w-0 flex-1">
        <p class="font-serif text-2xl leading-tight">{{ $order->order_number }}</p>
        <p class="mt-1 text-sm text-espresso-soft">{{ $order->created_at->format('M j, Y') }} · {{ $order->items->sum('quantity') }} {{ $order->items->sum('quantity') === 1 ? __('item') : __('items') }}</p>
    </div>
    <div class="flex items-center gap-5">
        <x-badge :color="$order->status->color()">{{ __($order->status->label()) }}</x-badge>
        <p class="font-serif text-2xl">{{ money($order->total) }}</p>
        <x-icon name="chevron-right" :size="18" class="hidden text-espresso-soft transition-transform group-hover:translate-x-1 sm:block" />
    </div>
</a>
