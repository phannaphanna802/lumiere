@extends('layouts.account')

@section('title', __('Order :number', ['number' => $order->order_number]))
@section('heading', __('Order :number', ['number' => $order->order_number]))

@use('App\Enums\OrderStatus')

@php
    // Tracking timeline: the normal path, or the path that ended the order early.
    $steps = [
        ['Order placed', $order->created_at, true],
        ['Confirmed', $order->confirmed_at, (bool) $order->confirmed_at],
        ['Processing', $order->processing_at, (bool) $order->processing_at],
        ['Shipped', $order->shipped_at, (bool) $order->shipped_at],
        ['Delivered', $order->delivered_at, (bool) $order->delivered_at],
    ];
    $closed = in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Returned, OrderStatus::Refunded, OrderStatus::ReturnRequested], true);
    $done = collect($steps)->filter(fn ($s) => $s[2])->count();
    $progress = ($done - 1) / (count($steps) - 1) * 100;
@endphp

@section('account')
    <a href="{{ route('account.orders.index') }}" class="flex min-h-11 items-center gap-2 text-sm text-espresso-soft hover:text-espresso"><x-icon name="arrow-left" :size="15" /> {{ __('All orders') }}</a>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <x-badge :color="$order->status->color()">{{ __($order->status->label()) }}</x-badge>
        <x-badge :color="$order->payment_status->color()">{{ __('Payment:') }} {{ __($order->payment_status->label()) }}</x-badge>
        <span class="text-sm text-espresso-soft">{{ __('Placed') }} {{ $order->created_at->format('M j, Y \a\t H:i') }}</span>
    </div>

    {{-- tracking --}}
    <div class="card mt-6">
        <h2 class="font-serif text-2xl">{{ __('Tracking') }}</h2>

        @if ($closed)
            <p class="mt-4 flex items-start gap-3 rounded-2xl bg-ivory p-4 text-sm">
                <x-icon name="info" :size="17" class="mt-0.5 text-champagne-deep" />
                <span>
                    @switch($order->status)
                        @case(OrderStatus::Cancelled) {{ __('This order was cancelled on :date.', ['date' => $order->cancelled_at?->format('M j, Y')]) }} @break
                        @case(OrderStatus::ReturnRequested) {{ __('Your return request is being reviewed.') }} @if ($order->return_reason){{ __('Reason:') }} “{{ $order->return_reason }}”@endif @break
                        @case(OrderStatus::Returned) {{ __('The return was completed on :date.', ['date' => $order->returned_at?->format('M j, Y')]) }} @break
                        @case(OrderStatus::Refunded) {{ __('This order was refunded on :date.', ['date' => $order->refunded_at?->format('M j, Y')]) }} @break
                    @endswitch
                </span>
            </p>
        @endif

        <ol class="relative mt-8 grid gap-6 sm:grid-cols-5 sm:gap-2">
            <span class="absolute left-[0.6rem] top-2 h-[calc(100%-1rem)] w-px bg-line sm:left-0 sm:top-[0.6rem] sm:h-px sm:w-full" aria-hidden="true"></span>
            <span class="absolute left-0 top-[0.6rem] hidden h-px bg-espresso transition-all duration-1000 sm:block" style="width: {{ $progress }}%" aria-hidden="true"></span>
            @foreach ($steps as [$label, $date, $reached])
                <li class="relative flex gap-4 sm:block">
                    <span class="relative z-10 grid size-5 shrink-0 place-items-center rounded-full border-2 {{ $reached ? 'border-espresso bg-espresso text-ivory' : 'border-line bg-white' }}">
                        @if ($reached) <x-icon name="check" :size="11" :stroke="3" /> @endif
                    </span>
                    <div class="sm:mt-3">
                        <p class="text-sm {{ $reached ? 'font-medium' : 'text-espresso-soft' }}">{{ __($label) }}</p>
                        <p class="text-xs text-espresso-soft">{{ $date?->format('M j, H:i') ?? '—' }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        @if ($order->tracking_number)
            <p class="mt-7 flex items-center gap-3 border-t border-line pt-5 text-sm"><x-icon name="truck" :size="17" class="text-champagne-deep" /> {{ __('Tracking number:') }} <strong class="font-medium">{{ $order->tracking_number }}</strong></p>
        @endif
    </div>

    {{-- payment --}}
    <div class="card mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-serif text-2xl">{{ __('Payment') }}</h2>
            <x-badge :color="$order->payment_status->color()">{{ __($order->payment_status->label()) }}</x-badge>
        </div>
        <p class="mt-2 text-sm text-espresso-soft">{{ __($order->payment_method->label()) }}</p>

        @if ($order->awaitsBankTransferProof())
            @if ($order->payment?->note && $order->payment_status->value === 'failed')
                <p class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ __('Your previous payment slip was not accepted:') }} {{ $order->payment->note }}</p>
            @endif
            <div class="mt-5 rounded-2xl bg-ivory p-5">@include('partials.bank-details')</div>
            @include('partials.payment-proof-form')
        @elseif ($order->payment_status->value === 'awaiting_verification')
            <p class="mt-4 flex items-start gap-3 rounded-2xl bg-ivory p-4 text-sm"><x-icon name="clock" :size="17" class="mt-0.5 text-champagne-deep" /> {{ __('Payment slip received (reference :reference). Awaiting verification by our team.', ['reference' => $order->payment?->transaction_reference]) }}</p>
        @elseif ($order->payment?->paid_at)
            <p class="mt-4 text-sm text-sage-deep">{{ __('Payment verified on :date.', ['date' => $order->payment->paid_at->format('M j, Y')]) }}</p>
        @endif
    </div>

    {{-- items --}}
    <div class="card mt-6">
        <h2 class="font-serif text-2xl">{{ __('Items') }}</h2>
        <ul class="mt-5 divide-y divide-line">
            @foreach ($order->items as $item)
                <li class="flex items-center gap-4 py-4 first:pt-0">
                    <img src="{{ $item->image_url }}" alt="" class="size-20 rounded-2xl object-cover" width="80" height="80" loading="lazy">
                    <div class="min-w-0 flex-1">
                        @if ($item->product && ! $item->product->trashed() && $item->product->status->value === 'active')
                            <a href="{{ route('products.show', $item->product) }}" class="font-serif text-xl leading-tight hover:text-champagne-deep">{{ $item->product_name }}</a>
                        @else
                            <p class="font-serif text-xl leading-tight">{{ $item->product_name }}</p>
                        @endif
                        <p class="text-xs text-espresso-soft">@if ($item->variant_name){{ $item->variant_name }} · @endif {{ __('SKU') }} {{ $item->sku }}</p>
                        <p class="mt-1 text-sm text-espresso-soft">{{ $item->quantity }} × {{ money($item->unit_price) }}</p>
                    </div>
                    <p class="text-sm">{{ money($item->line_total) }}</p>
                </li>
            @endforeach
        </ul>
        <div class="mt-4 grid gap-8 border-t border-line pt-6 sm:grid-cols-2">
            <div class="text-sm leading-relaxed">
                <p class="field-label">{{ __('Delivery address') }}</p>
                <p>{{ $order->customer_name }}<br>{{ $order->shipping_address }}<br>{{ $order->customer_phone }}<br>{{ $order->customer_email }}</p>
                @if ($order->customer_note)
                    <p class="field-label mt-5">{{ __('Your note') }}</p>
                    <p class="text-espresso-soft">{{ $order->customer_note }}</p>
                @endif
            </div>
            @include('partials.order-summary')
        </div>
    </div>

    {{-- actions --}}
    @if ($order->canBeCancelledByCustomer() || $order->canRequestReturn())
        <div class="card mt-6" x-data="{ returning: {{ $errors->has('reason') ? 'true' : 'false' }} }">
            <h2 class="font-serif text-2xl">{{ __('Need to change something?') }}</h2>
            @if ($order->canBeCancelledByCustomer())
                <p class="mt-2 text-sm text-espresso-soft">{{ __('You can cancel this order while it has not been processed yet.') }}</p>
                <form method="POST" action="{{ route('account.orders.cancel', $order) }}" class="mt-5" onsubmit="return confirm(@js(__('Cancel this order?')))">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm">{{ __('Cancel order') }}</button>
                </form>
            @endif
            @if ($order->canRequestReturn())
                <p class="mt-2 text-sm text-espresso-soft">{{ __('Returns are accepted within :days days of delivery.', ['days' => setting('return_window_days', 14)]) }}</p>
                <button type="button" class="btn btn-outline btn-sm mt-5" x-show="!returning" @click="returning = true">{{ __('Request a return') }}</button>
                <form method="POST" action="{{ route('account.orders.return', $order) }}" class="mt-5 space-y-4" x-show="returning" x-cloak>
                    @csrf
                    <x-form.textarea name="reason" label="Why would you like to return this order?" rows="3" required minlength="10" maxlength="500" />
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('Send return request') }}</button>
                </form>
            @endif
        </div>
    @endif
@endsection
