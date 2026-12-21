@extends('layouts.account')

@section('title', 'My account')
@section('heading', 'Hello, '.Str::before($user->name, ' '))

@section('account')
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ([
            ['Orders', $ordersCount, 'box', route('account.orders.index')],
            ['Wishlist', $wishlistCount, 'heart', route('account.wishlist')],
            ['Reviews', $reviewsCount, 'star', route('account.reviews.index')],
        ] as [$label, $value, $icon, $url])
            <a href="{{ $url }}" class="rounded-3xl border border-line bg-white p-6 transition hover:border-champagne hover:shadow-soft">
                <span class="grid size-11 place-items-center rounded-full bg-cream text-champagne-deep"><x-icon :name="$icon" :size="18" /></span>
                <p class="mt-5 font-serif text-5xl">{{ $value }}</p>
                <p class="mt-1 text-xs uppercase tracking-[0.2em] text-espresso-soft">{{ __($label) }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-12 flex items-end justify-between">
        <h2 class="font-serif text-3xl">{{ __('Recent orders') }}</h2>
        @if ($ordersCount > 0) <a href="{{ route('account.orders.index') }}" class="link">{{ __('All orders') }}</a> @endif
    </div>
    <div class="mt-6 space-y-4">
        @forelse ($recentOrders as $order)
            @include('partials.order-card')
        @empty
            <div class="rounded-3xl border border-dashed border-line px-6 py-14 text-center">
                <p class="font-serif text-3xl">{{ __('No orders yet') }}</p>
                <p class="mt-2 text-sm text-espresso-soft">{{ __('Your orders will appear here once you have placed one.') }}</p>
                <a href="{{ route('shop.index') }}" class="btn btn-primary btn-sm mt-6">{{ __('Start shopping') }}</a>
            </div>
        @endforelse
    </div>

    <div class="mt-12 grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="flex items-center justify-between">
                <h2 class="font-serif text-2xl">{{ __('Default address') }}</h2>
                <a href="{{ route('account.addresses.index') }}" class="text-xs underline underline-offset-4">{{ __('Manage') }}</a>
            </div>
            @if ($defaultAddress)
                <p class="mt-4 text-sm leading-relaxed text-espresso-soft"><span class="font-medium text-espresso">{{ $defaultAddress->recipient_name }}</span><br>{{ $defaultAddress->one_line }}<br>{{ $defaultAddress->phone }}</p>
            @else
                <p class="mt-4 text-sm text-espresso-soft">{{ __('No address saved yet.') }}</p>
                <a href="{{ route('account.addresses.create') }}" class="btn btn-outline btn-sm mt-5">{{ __('Add address') }}</a>
            @endif
        </div>
        <div class="card">
            <h2 class="font-serif text-2xl">{{ __('Latest updates') }}</h2>
            <ul class="mt-4 divide-y divide-line text-sm">
                @forelse ($notifications as $notification)
                    <li class="py-3">
                        <a href="{{ $notification->data['url'] ?? route('account.orders.index') }}" class="block hover:text-champagne-deep">
                            <span class="block font-medium">{{ $notification->data['title'] ?? __('Update') }}</span>
                            <span class="block text-espresso-soft">{{ $notification->data['message'] ?? '' }}</span>
                            <span class="mt-1 block text-xs text-espresso-soft/70">{{ $notification->created_at->diffForHumans() }}</span>
                        </a>
                    </li>
                @empty
                    <li class="py-3 text-espresso-soft">{{ __('Order updates will appear here.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
