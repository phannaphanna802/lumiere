@extends('layouts.storefront')

@section('title', __('Shopping bag'))
@section('hide_newsletter', true)

@section('content')
    <section class="shell pb-24 pt-10 lg:pb-32 lg:pt-16">
        <h1 class="display" data-split>{{ __('Your bag') }}</h1>

        @foreach ($notices as $notice)
            <p class="mt-6 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900" role="alert"><x-icon name="alert" :size="17" class="mt-0.5" /> {{ $notice }}</p>
        @endforeach

        @if ($summary->isEmpty())
            <div class="mt-12 rounded-[2rem] border border-line bg-white px-6 py-24 text-center">
                <span class="mx-auto grid size-20 place-items-center rounded-full bg-cream text-champagne-deep"><x-icon name="bag" :size="28" /></span>
                <p class="mt-6 font-serif text-4xl">{{ __('Your bag is waiting to be filled') }}</p>
                <p class="lead mx-auto mt-3 max-w-md">{{ __('Explore the collection and add your favourites.') }}</p>
                <a href="{{ route('shop.index') }}" class="btn btn-primary mt-8">{{ __('Continue shopping') }}</a>
            </div>
        @else
            <div class="mt-12 grid gap-12 lg:grid-cols-[1fr_24rem] lg:gap-16">
                <div>
                    @include('partials.free-shipping', ['class' => 'mb-8 rounded-2xl border border-line bg-white p-5'])

                    <ul class="divide-y divide-line border-y border-line">
                        @foreach ($summary->items as $item)
                            <li class="grid grid-cols-[6rem_1fr] gap-5 py-7 sm:grid-cols-[8rem_1fr_auto] sm:gap-7">
                                <a href="{{ route('products.show', $item->product) }}" class="aspect-[4/5] overflow-hidden rounded-2xl bg-cream">
                                    <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" class="size-full object-cover" width="160" height="200">
                                </a>
                                <div class="flex min-w-0 flex-col">
                                    <p class="text-[0.62rem] uppercase tracking-[0.22em] text-espresso-soft">{{ $item->product->category?->name }}</p>
                                    <a href="{{ route('products.show', $item->product) }}" class="mt-1 font-serif text-2xl leading-tight sm:text-3xl">{{ $item->product->name }}</a>
                                    @if ($item->variant)
                                        <p class="mt-1 text-sm text-espresso-soft">{{ __('Size:') }} {{ $item->variant->name }}</p>
                                    @endif
                                    <p class="mt-1 text-sm text-espresso-soft">{{ money($item->unitPrice()) }} {{ __('each') }}</p>

                                    <div class="mt-auto flex flex-wrap items-center gap-4 pt-4">
                                        <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center gap-2"
                                            x-data="quantity({{ $item->quantity }}, {{ max(1, min($item->availableStock(), config('shop.max_quantity_per_item'))) }})">
                                            @csrf @method('PATCH')
                                            <div class="inline-flex h-11 items-center rounded-full border border-line bg-white">
                                                <button type="button" class="grid size-11 place-items-center rounded-full" @click="decrease(); $nextTick(() => $el.closest('form').submit())" aria-label="{{ __('Decrease quantity') }}"><x-icon name="minus" :size="14" /></button>
                                                <label class="sr-only" for="qty-{{ $item->id }}">{{ __('Quantity of :product', ['product' => $item->product->name]) }}</label>
                                                <input id="qty-{{ $item->id }}" type="number" name="quantity" x-model.number="value" value="{{ $item->quantity }}" min="1" :max="max" inputmode="numeric" @change="clamp(); $nextTick(() => $el.closest('form').submit())"
                                                    class="w-10 bg-transparent text-center text-sm [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none">
                                                <button type="button" class="grid size-11 place-items-center rounded-full disabled:opacity-30" :disabled="value >= max" @click="increase(); $nextTick(() => $el.closest('form').submit())" aria-label="{{ __('Increase quantity') }}"><x-icon name="plus" :size="14" /></button>
                                            </div>
                                            <noscript><button class="btn btn-outline btn-sm">{{ __('Update') }}</button></noscript>
                                        </form>
                                        <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="flex min-h-11 items-center gap-2 text-sm text-espresso-soft hover:text-espresso"><x-icon name="trash" :size="15" /> {{ __('Remove') }}</button>
                                        </form>
                                    </div>
                                </div>
                                <p class="col-span-2 text-right font-serif text-2xl sm:col-span-1">{{ money($item->lineTotalCents() / 100) }}</p>
                            </li>
                        @endforeach
                    </ul>

                    <a href="{{ route('shop.index') }}" class="link mt-8"><x-icon name="arrow-left" :size="14" class="mr-2 inline" /> {{ __('Continue shopping') }}</a>
                </div>

                <aside class="lg:sticky lg:top-28 lg:self-start">
                    <div class="card">
                        <h2 class="font-serif text-3xl">{{ __('Order summary') }}</h2>
                        <div class="mt-6">@include('partials.coupon-form')</div>
                        <div class="mt-6 border-t border-line pt-6">@include('partials.order-totals')</div>
                        <p class="mt-3 text-xs text-espresso-soft">{{ __('Shown with standard delivery. Choose your delivery method at checkout.') }}</p>
                        <a href="{{ route('checkout.show') }}" class="btn btn-primary btn-block mt-6">{{ __('Proceed to checkout') }}</a>
                        <p class="mt-4 flex items-center justify-center gap-2 text-xs text-espresso-soft"><x-icon name="lock" :size="13" /> {{ __('Secure checkout · Prices confirmed by our server') }}</p>
                    </div>
                </aside>
            </div>
        @endif
    </section>
@endsection
