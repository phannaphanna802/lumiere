@extends('layouts.storefront')

@section('hide_newsletter', true)

@section('content')
    @php
        $accountNav = [
            ['account.dashboard', 'Overview', 'home', 'account.dashboard'],
            ['account.orders.index', 'Orders', 'box', 'account.orders.*'],
            ['account.addresses.index', 'Addresses', 'pin', 'account.addresses.*'],
            ['account.wishlist', 'Wishlist', 'heart', 'account.wishlist'],
            ['account.reviews.index', 'Reviews', 'star', 'account.reviews.*'],
            ['account.profile.edit', 'Profile & password', 'user', 'account.profile.*'],
        ];
    @endphp
    <section class="shell pb-24 pt-10 lg:pb-32 lg:pt-14">
        <p class="eyebrow">{{ __('My account') }}</p>
        <h1 class="mt-3 font-serif text-5xl sm:text-6xl">@yield('heading')</h1>

        @if (! auth()->user()->hasVerifiedEmail())
            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                <p class="flex items-center gap-3"><x-icon name="mail" :size="17" /> {{ __('Please verify your e-mail address to place orders and write reviews.') }}</p>
                <form method="POST" action="{{ route('verification.send') }}">@csrf <button class="min-h-9 font-medium underline underline-offset-4">{{ __('Resend link') }}</button></form>
            </div>
        @endif

        <div class="mt-10 grid gap-10 lg:grid-cols-[15rem_1fr] lg:gap-16">
            <nav aria-label="{{ __('Account') }}" class="lg:sticky lg:top-28 lg:self-start">
                <ul class="snap-row -mx-5 flex gap-2 overflow-x-auto px-5 lg:mx-0 lg:flex-col lg:gap-1 lg:px-0">
                    @foreach ($accountNav as [$route, $label, $icon, $pattern])
                        <li class="shrink-0">
                            <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
                                class="flex min-h-11 items-center gap-3 rounded-full px-5 text-sm transition {{ request()->routeIs($pattern) ? 'bg-espresso text-ivory' : 'bg-white text-espresso-soft hover:text-espresso lg:bg-transparent' }}">
                                <x-icon :name="$icon" :size="16" /> {{ __($label) }}
                            </a>
                        </li>
                    @endforeach
                    <li class="shrink-0 lg:mt-4 lg:border-t lg:border-line lg:pt-4">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-full px-5 text-sm text-espresso-soft hover:text-espresso"><x-icon name="logout" :size="16" /> {{ __('Sign out') }}</button>
                        </form>
                    </li>
                </ul>
            </nav>
            <div class="min-w-0">
                @yield('account')
            </div>
        </div>
    </section>
@endsection
