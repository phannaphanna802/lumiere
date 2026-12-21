@extends('layouts.storefront')

@section('title', __('Order :number', ['number' => $order->order_number]))
@section('hide_newsletter', true)

@section('content')
    <section class="shell max-w-4xl pb-24 pt-14 lg:pb-32 lg:pt-20">
        <div class="text-center">
            <span class="mx-auto grid size-20 place-items-center rounded-full bg-sage/30 text-sage-deep" data-reveal="scale"><x-icon name="check" :size="32" /></span>
            <p class="eyebrow mt-8">{{ __('Order') }} {{ $order->order_number }}</p>
            <h1 class="display mt-4" data-split>{{ __('Thank you,') }} {{ Str::before($order->customer_name, ' ') }}.</h1>
            <p class="lead mx-auto mt-5 max-w-xl" data-reveal>
                {{ __('Your order has been received. A confirmation was sent to') }} <strong class="font-medium text-espresso">{{ $order->customer_email }}</strong>.
            </p>
        </div>

        {{-- Payment status: never shown as paid until it is verified. --}}
        <div class="card mt-12" data-reveal>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-serif text-3xl">{{ __('Payment') }}</h2>
                <x-badge :color="$order->payment_status->color()">{{ __($order->payment_status->label()) }}</x-badge>
            </div>
            <p class="mt-2 text-sm text-espresso-soft">{{ __($order->payment_method->label()) }} — {{ __($order->payment_method->description()) }}</p>

            @if ($order->awaitsBankTransferProof())
                <div class="mt-6 rounded-2xl bg-ivory p-5 sm:p-6">
                    @include('partials.bank-details')
                </div>
                @include('partials.payment-proof-form')
            @elseif ($order->payment_status->value === 'awaiting_verification')
                <p class="mt-5 flex items-start gap-3 rounded-2xl bg-ivory p-5 text-sm"><x-icon name="clock" :size="17" class="mt-0.5 text-champagne-deep" /> {{ __('We have received your payment slip. Our team will verify it shortly and confirm your order.') }}</p>
            @endif
        </div>

        <div class="card mt-6" data-reveal>
            <h2 class="font-serif text-3xl">{{ __('Order details') }}</h2>
            <ul class="mt-6 divide-y divide-line">
                @foreach ($order->items as $item)
                    <li class="flex items-center gap-4 py-4 first:pt-0">
                        <img src="{{ $item->image_url }}" alt="" class="size-16 rounded-xl object-cover" width="64" height="64">
                        <span class="min-w-0 flex-1">
                            <span class="block font-serif text-xl leading-tight">{{ $item->product_name }}</span>
                            <span class="block text-xs text-espresso-soft">@if ($item->variant_name){{ $item->variant_name }} · @endif {{ __('Qty') }} {{ $item->quantity }} × {{ money($item->unit_price) }}</span>
                        </span>
                        <span class="text-sm">{{ money($item->line_total) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 grid gap-8 border-t border-line pt-6 sm:grid-cols-2">
                <div class="text-sm leading-relaxed">
                    <p class="field-label">{{ __('Delivering to') }}</p>
                    <p>{{ $order->customer_name }}<br>{{ $order->shipping_address }}<br>{{ $order->customer_phone }}</p>
                </div>
                @include('partials.order-summary', ['order' => $order])
            </div>
        </div>

        <div class="mt-10 flex flex-wrap justify-center gap-3">
            <a href="{{ route('account.orders.show', $order) }}" class="btn btn-primary">{{ __('Track this order') }}</a>
            <a href="{{ route('shop.index') }}" class="btn btn-outline">{{ __('Continue shopping') }}</a>
        </div>
    </section>
@endsection
