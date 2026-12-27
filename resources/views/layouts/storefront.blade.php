<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php $storeName = setting('store_name', config('app.name')); @endphp
    <title>@hasSection('title')@yield('title') · {{ $storeName }}@else{{ $storeName }} · {{ setting('store_tagline') }}@endif</title>
    <meta name="description" content="@yield('meta_description', setting('store_tagline'))">
    <meta name="theme-color" content="#F7F5F2">
    @include('partials.theme-bootstrap')
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    {{-- Runs before first paint: enables JS-only styles, skips the intro on later pages. --}}
    <script>
        (function (d) {
            var c = d.documentElement.classList;
            c.add('js');
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) c.add('motion-ok');
            try { if (sessionStorage.getItem('lumiere-intro')) c.add('intro-done'); } catch (e) { c.add('intro-done'); }
        })(document);
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen overflow-x-clip"
    data-cart-count="{{ $cartCount }}"
    data-cart-drawer-url="{{ route('cart.drawer') }}"
    @auth data-auth="1" @endauth
    x-data
    :class="{ 'overflow-hidden': $store.cart.open || $store.quickView.open || $store.ui.menu || $store.ui.search }"
    @keydown.escape.window="$store.cart.open = false; $store.quickView.open = false; $store.ui.menu = false; $store.ui.search = false">

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-full focus:bg-espresso focus:px-5 focus:py-3 focus:text-ivory">{{ __('Skip to content') }}</a>

    {{-- Intro curtain (first page view of a session only) --}}
    <div class="intro-curtain fixed inset-0 z-[90] flex-col items-center justify-center bg-ivory" aria-hidden="true">
        <div class="flex overflow-hidden font-serif text-4xl uppercase tracking-[0.4em] text-espresso sm:text-6xl">
            @foreach (mb_str_split(explode(' ', $storeName)[0]) as $letter)
                <span data-intro-letter class="inline-block">{{ $letter }}</span>
            @endforeach
        </div>
        <span data-intro-line class="mt-6 block h-px w-40 origin-left scale-x-0 bg-champagne-deep"></span>
    </div>

    {{-- 1. Announcement bar --}}
    @if ($announcements->isNotEmpty())
        <div class="relative z-40 bg-espresso text-ivory" x-data="announcements({{ $announcements->count() }})">
            <div class="shell relative flex h-10 items-center justify-center overflow-hidden text-center">
                @foreach ($announcements as $i => $announcement)
                    <p class="absolute inset-x-4 truncate text-[0.6rem] font-medium uppercase tracking-[0.14em] transition-all duration-700 sm:inset-x-5 sm:text-[0.66rem] sm:tracking-[0.26em]"
                        x-bind:class="index === {{ $i }} ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-3 pointer-events-none'"
                        @if ($i > 0) x-cloak @endif>
                        @if ($announcement->link)
                            <a href="{{ $announcement->link }}" class="hover:text-champagne">{{ $announcement->title }}</a>
                        @else
                            {{ $announcement->title }}
                        @endif
                    </p>
                @endforeach
            </div>
        </div>
    @endif

    {{-- 2-3. Navigation + logo --}}
    <header x-data="siteHeader" class="sticky top-0 z-40 transition-[background-color,box-shadow,border-color] duration-500"
        :class="scrolled ? 'bg-ivory/95 shadow-[0_1px_0_0_var(--color-line)] backdrop-blur-md' : 'bg-transparent'">
        <div class="shell grid h-[4.5rem] grid-cols-[1fr_auto_1fr] items-center lg:h-20">
            <div class="flex items-center gap-8">
                <button type="button" class="-ml-2 grid size-11 place-items-center lg:hidden" @click="$store.ui.menu = true" aria-label="{{ __('Open menu') }}">
                    <x-icon name="menu" :size="22" />
                </button>
                <nav class="hidden items-center gap-8 lg:flex" aria-label="{{ __('Main navigation') }}">
                    <div class="group relative">
                        <a href="{{ route('shop.index') }}" class="nav-link" @if (request()->routeIs('shop.*')) aria-current="page" @endif>{{ __('Shop') }}</a>
                        <div class="invisible absolute left-0 top-full z-50 w-64 translate-y-2 pt-5 opacity-0 transition-all duration-300 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100">
                            <div class="rounded-2xl border border-line bg-white p-3 shadow-soft">
                                <a href="{{ route('shop.index') }}" class="block rounded-xl px-4 py-2.5 text-sm transition hover:bg-ivory">{{ __('All products') }}</a>
                                @foreach ($navCategories as $category)
                                    <a href="{{ route('shop.index', ['category' => $category->slug]) }}" class="block rounded-xl px-4 py-2.5 text-sm transition hover:bg-ivory">{{ $category->name }}</a>
                                @endforeach
                                <a href="{{ route('shop.index', ['sale' => 1]) }}" class="block rounded-xl px-4 py-2.5 text-sm text-champagne-deep transition hover:bg-ivory">{{ __('Special offers') }}</a>
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('shop.index', ['sort' => 'popular']) }}" class="nav-link">{{ __('Best sellers') }}</a>
                    <a href="{{ route('about') }}" class="nav-link" @if (request()->routeIs('about')) aria-current="page" @endif>{{ __('Our story') }}</a>
                    <a href="{{ route('contact') }}" class="nav-link" @if (request()->routeIs('contact')) aria-current="page" @endif>{{ __('Contact') }}</a>
                </nav>
            </div>

            <a href="{{ route('home') }}" class="justify-self-center" aria-label="{{ $storeName }} home">
                <x-logo />
            </a>

            <div class="flex items-center justify-end gap-0.5 sm:gap-1.5">
                <x-locale-switcher class="hidden lg:inline-flex" />
                @if (auth()->user()?->is_active && auth()->user()->isStaffMember())
                    <a
                        href="{{ route('admin.dashboard') }}"
                        aria-label="Admin dashboard"
                        class="group inline-flex min-h-12 shrink-0 items-center gap-2  rounded-full
                            border border-espresso/15 bg-white/80 px-4
                            text-xs font-semibold tracking-wide text-espresso
                            shadow-sm shadow-espresso/5 backdrop-blur-sm
                            transition-all duration-300 ease-out
                            hover:-translate-y-0.5 hover:border-espresso
                            hover:bg-espresso hover:text-ivory hover:shadow-md hover:shadow-espresso/15
                            active:translate-y-0 active:scale-95"
                    >
                        <span class="flex size-7 items-center justify-center rounded-full
                                    bg-espresso/5 transition-colors duration-300
                                    group-hover:bg-white/15">
                            <x-icon name="grid" :size="14" />
                        </span>

                        <span>Dashboard</span>

                        <x-icon
                            name="arrow-up-right"
                            :size="13"
                            class="opacity-50 transition-all duration-300
                                group-hover:translate-x-0.5 group-hover:-translate-y-0.5
                                group-hover:opacity-100"
                        />
                    </a>
                @endif
                <button x-data="themeToggle" x-cloak type="button" @click="toggle()"
                   :aria-label="isDark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'"
                   :aria-pressed="isDark.toString()" title="{{ __('Toggle color theme') }}"
                   class="grid size-10 place-items-center rounded-full transition hover:bg-cream sm:size-11">
                   <span x-show="!isDark"><x-icon name="moon" /></span>
                   <span x-show="isDark"><x-icon name="sun" /></span>
                </button>
                <button type="button" class="grid size-10 place-items-center rounded-full transition hover:bg-cream sm:size-11" @click="$store.ui.search = true; $nextTick(() => document.getElementById('site-search').focus())" aria-label="{{ __('Search') }}">
                    <x-icon name="search" />
                </button>
                <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="hidden size-11 place-items-center rounded-full transition hover:bg-cream sm:grid" aria-label="{{ auth()->check() ? __('My account') : __('Sign in') }}">
                    <x-icon name="user" />
                </a>
                <a href="{{ auth()->check() ? route('account.wishlist') : route('login') }}" class="relative hidden size-11 place-items-center rounded-full transition hover:bg-cream sm:grid" aria-label="{{ __('Wishlist') }}">
                    <x-icon name="heart" />
                    <span data-wishlist-count class="absolute right-1 top-1 grid h-4 min-w-4 place-items-center rounded-full bg-champagne px-1 text-[0.6rem] font-medium {{ $wishlistCount ? '' : 'hidden' }}">{{ $wishlistCount }}</span>
                </a>
                <a href="{{ route('cart.index') }}" @click.prevent="$store.cart.show()" class="relative grid size-10 place-items-center rounded-full transition hover:bg-cream sm:-mr-2 sm:size-11" aria-label="{{ __('Shopping bag') }}">
                    <x-icon name="bag" />
                    <span class="absolute right-1 top-1 grid h-4 min-w-4 place-items-center rounded-full bg-espresso px-1 text-[0.6rem] font-medium text-ivory"
                        x-show="$store.cart.count > 0" x-text="$store.cart.count" @if (! $cartCount) style="display:none" @endif>{{ $cartCount }}</span>
                </a>
            </div>
        </div>
    </header>

    {{-- Flash messages become toasts (and stay readable without JavaScript). --}}
    @foreach (['success' => 'success', 'status' => 'success', 'error' => 'error'] as $key => $type)
        @if (session($key))
            <div data-flash="{{ __(session($key)) }}" data-flash-type="{{ $type }}"></div>
            <noscript><div class="shell mt-4"><p class="rounded-2xl border border-line bg-white px-5 py-4 text-sm">{{ __(session($key)) }}</p></div></noscript>
        @endif
    @endforeach

    <main id="main">
        @yield('content')
    </main>

    {{-- 13. Newsletter --}}
    @unless (View::hasSection('hide_newsletter'))
        <section id="newsletter" class="scroll-mt-24 bg-espresso text-ivory">
            <div class="shell grid gap-10 py-20 lg:grid-cols-2 lg:items-center lg:py-28">
                <div data-reveal>
                    <p class="eyebrow !text-champagne">{{ __('The skincare journal') }}</p>
                    <h2 class="heading mt-5 max-w-xl">{{ __('Rituals, launches and quiet') }} <em class="font-normal italic text-champagne">{{ __('little luxuries') }}</em>.</h2>
                </div>
                <div data-reveal data-delay="0.1">
                    <p class="lead max-w-md text-ivory/70">{{ __('Join our list for early access to new formulas and members-only offers. One thoughtful letter a month, never more.') }}</p>
                    @if (session('newsletter_success'))
                        <p class="mt-8 flex items-center gap-3 rounded-2xl border border-white/15 bg-white/5 px-5 py-4 text-sm" role="status">
                            <x-icon name="check-circle" class="text-champagne" /> {{ __(session('newsletter_success')) }}
                        </p>
                    @else
                        <form method="POST" action="{{ route('newsletter.store') }}" class="mt-8 flex max-w-md flex-col gap-3 sm:flex-row">
                            @csrf
                            <label for="newsletter-email" class="sr-only">{{ __('E-mail address') }}</label>
                            <input id="newsletter-email" type="email" name="email" required autocomplete="email" placeholder="{{ __('Your e-mail address') }}"
                                value="{{ $errors->newsletter->any() ? old('email') : '' }}"
                                class="min-h-12 flex-1 rounded-full border border-white/25 bg-transparent px-6 text-sm text-ivory placeholder:text-ivory/70 focus:border-champagne focus:outline-none">
                            <button type="submit" class="btn btn-champagne">{{ __('Subscribe') }}</button>
                        </form>
                        @if ($errors->newsletter->any())
                            <p class="mt-3 text-sm text-red-300" role="alert">{{ $errors->newsletter->first('email') }}</p>
                        @endif
                        <p class="mt-4 text-xs text-ivory/70">{{ __('By subscribing you agree to our') }} <a class="underline underline-offset-4" href="{{ route('pages.show', 'privacy-policy') }}">{{ __('privacy policy') }}</a>. {{ __('Unsubscribe at any time.') }}</p>
                    @endif
                </div>
            </div>
        </section>
    @endunless

    {{-- 15. Footer --}}
    <footer class="bg-cream">
        <div class="shell grid gap-12 py-16 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr] lg:py-24">
            <div>
                <x-logo class="!items-start" />
                <p class="mt-6 max-w-xs text-sm leading-relaxed text-espresso-soft">{{ setting('store_tagline') }}</p>
                <div class="mt-6 flex gap-2">
                    @foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook'] as $network => $label)
                        @if (setting('social_'.$network))
                            <a href="{{ setting('social_'.$network) }}" target="_blank" rel="noopener noreferrer" class="grid size-11 place-items-center rounded-full border border-espresso/15 transition hover:border-espresso hover:bg-espresso hover:text-ivory" aria-label="{{ $label }}">
                                <x-icon :name="$network" :size="17" />
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            <nav aria-label="Shop">
                <h3 class="eyebrow text-espresso">{{ __('Shop') }}</h3>
                <ul class="mt-5 space-y-3 text-sm text-espresso-soft">
                    <li><a class="transition hover:text-espresso" href="{{ route('shop.index') }}">{{ __('All products') }}</a></li>
                    @foreach ($navCategories as $category)
                        <li><a class="transition hover:text-espresso" href="{{ route('shop.index', ['category' => $category->slug]) }}">{{ $category->name }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <nav aria-label="Customer care">
                <h3 class="eyebrow text-espresso">{{ __('Customer care') }}</h3>
                <ul class="mt-5 space-y-3 text-sm text-espresso-soft">
                    <li><a class="transition hover:text-espresso" href="{{ route('about') }}">{{ __('About us') }}</a></li>
                    <li><a class="transition hover:text-espresso" href="{{ route('contact') }}">{{ __('Contact') }}</a></li>
                    <li><a class="transition hover:text-espresso" href="{{ route('faq') }}">{{ __('FAQ') }}</a></li>
                    <li><a class="transition hover:text-espresso" href="{{ route('pages.show', 'shipping-policy') }}">{{ __('Shipping policy') }}</a></li>
                    <li><a class="transition hover:text-espresso" href="{{ route('pages.show', 'return-policy') }}">{{ __('Return policy') }}</a></li>
                    <li><a class="transition hover:text-espresso" href="{{ auth()->check() ? route('account.orders.index') : route('login') }}">{{ __('Track your order') }}</a></li>
                </ul>
            </nav>

            <div>
                <h3 class="eyebrow text-espresso">{{ __('Visit & contact') }}</h3>
                <ul class="mt-5 space-y-3 text-sm text-espresso-soft">
                    @if (setting('contact_address'))
                        <li class="flex gap-3"><x-icon name="pin" :size="16" class="mt-0.5" /> <span>{{ setting('contact_address') }}</span></li>
                    @endif
                    @if (setting('contact_phone'))
                        <li class="flex gap-3"><x-icon name="phone" :size="16" class="mt-0.5" /> <a class="hover:text-espresso" href="tel:{{ preg_replace('/[^0-9+]/', '', setting('contact_phone')) }}">{{ setting('contact_phone') }}</a></li>
                    @endif
                    @if (setting('contact_email'))
                        <li class="flex gap-3"><x-icon name="mail" :size="16" class="mt-0.5" /> <a class="hover:text-espresso" href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></li>
                    @endif
                    @if (setting('contact_hours'))
                        <li class="flex gap-3"><x-icon name="clock" :size="16" class="mt-0.5" /> <span>{{ setting('contact_hours') }}</span></li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="border-t border-espresso/10">
            <div class="shell flex flex-col gap-4 py-7 text-xs text-espresso-soft sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ now()->year }} {{ $storeName }}. {{ __('All rights reserved.') }}</p>
                <ul class="flex flex-wrap gap-x-6 gap-y-2">
                    <li><a class="hover:text-espresso" href="{{ route('pages.show', 'privacy-policy') }}">{{ __('Privacy policy') }}</a></li>
                    <li><a class="hover:text-espresso" href="{{ route('pages.show', 'terms-and-conditions') }}">{{ __('Terms & conditions') }}</a></li>
                </ul>
            </div>
        </div>
    </footer>

    {{-- Mobile navigation --}}
    <div x-cloak x-show="$store.ui.menu" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="{{ __('Menu') }}">
        <div class="absolute inset-0 bg-espresso/40" x-show="$store.ui.menu" x-transition.opacity.duration.400ms @click="$store.ui.menu = false"></div>
        <div class="absolute inset-y-0 left-0 flex w-[min(88vw,24rem)] flex-col bg-ivory"
            x-show="$store.ui.menu"
            x-transition:enter="drawer-enter" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="drawer-leave" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full">
            <div class="flex h-[4.5rem] items-center justify-between px-5">
                <x-logo small />
                <button type="button" class="-mr-2 grid size-11 place-items-center" @click="$store.ui.menu = false" aria-label="{{ __('Close menu') }}"><x-icon name="x" :size="22" /></button>
            </div>
            <nav class="flex-1 overflow-y-auto px-5 pb-8" aria-label="Mobile">
                <ul class="divide-y divide-line border-y border-line font-serif text-[1.7rem]">
                    <li><a class="flex min-h-14 items-center justify-between py-3" href="{{ route('shop.index') }}">{{ __('Shop all') }} <x-icon name="arrow-right" :size="18" /></a></li>
                    @foreach ($navCategories as $category)
                        <li><a class="flex min-h-14 items-center py-3" href="{{ route('shop.index', ['category' => $category->slug]) }}">{{ $category->name }}</a></li>
                    @endforeach
                    <li><a class="flex min-h-14 items-center py-3" href="{{ route('about') }}">{{ __('Our story') }}</a></li>
                </ul>
                <ul class="mt-6 space-y-1 text-sm">
                    <li><a class="flex min-h-11 items-center gap-3" href="{{ auth()->check() ? route('account.dashboard') : route('login') }}"><x-icon name="user" :size="18" /> {{ auth()->check() ? __('My account') : __('Sign in / Register') }}</a></li>
                    @if (auth()->user()?->is_active && auth()->user()->isStaffMember())
                        <li><a class="flex min-h-11 items-center gap-3 font-medium text-espresso" href="{{ route('admin.dashboard') }}"><x-icon name="grid" :size="18" /> Admin dashboard</a></li>
                    @endif
                    <li><a class="flex min-h-11 items-center gap-3" href="{{ auth()->check() ? route('account.wishlist') : route('login') }}"><x-icon name="heart" :size="18" /> {{ __('Wishlist') }}</a></li>
                    <li><a class="flex min-h-11 items-center gap-3" href="{{ route('faq') }}"><x-icon name="help" :size="18" /> {{ __('FAQ') }}</a></li>
                    <li><a class="flex min-h-11 items-center gap-3" href="{{ route('contact') }}"><x-icon name="mail" :size="18" /> {{ __('Contact') }}</a></li>
                </ul>
                <div class="mt-8 border-t border-line pt-5"><x-locale-switcher /></div>
            </nav>
        </div>
    </div>

    {{-- Search overlay --}}
    <div x-cloak x-show="$store.ui.search" x-transition.opacity.duration.300ms class="fixed inset-0 z-50 bg-ivory/98" role="dialog" aria-modal="true" aria-label="{{ __('Search') }}">
        <div class="shell flex h-full flex-col pt-6">
            <div class="flex justify-end">
                <button type="button" class="grid size-11 place-items-center rounded-full hover:bg-cream" @click="$store.ui.search = false" aria-label="{{ __('Close search') }}"><x-icon name="x" :size="22" /></button>
            </div>
            <form action="{{ route('shop.index') }}" method="GET" class="mx-auto mt-[12vh] w-full max-w-3xl" role="search">
                <label for="site-search" class="eyebrow">{{ __('Search the collection') }}</label>
                <div class="mt-4 flex items-center gap-4 border-b border-espresso/40 pb-3">
                    <x-icon name="search" :size="24" />
                    <input id="site-search" type="search" name="q" maxlength="80" placeholder="{{ __('Serum, vitamin C, dry skin…') }}" autocomplete="off"
                        class="w-full bg-transparent font-serif text-3xl placeholder:text-espresso-soft/40 focus:outline-none sm:text-5xl">
                    <button type="submit" class="grid size-12 shrink-0 place-items-center rounded-full bg-espresso text-ivory" aria-label="{{ __('Search') }}"><x-icon name="arrow-right" /></button>
                </div>
                <div class="mt-8 flex flex-wrap gap-2">
                    @foreach ($navCategories as $category)
                        <a href="{{ route('shop.index', ['category' => $category->slug]) }}" class="chip hover:border-espresso">{{ $category->name }}</a>
                    @endforeach
                </div>
            </form>
        </div>
    </div>

    {{-- Mini cart (content rendered by Blade: storefront/cart/drawer-content) --}}
    <div x-cloak x-show="$store.cart.open" class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="{{ __('Shopping bag') }}">
        <div class="absolute inset-0 bg-espresso/40" x-show="$store.cart.open" x-transition.opacity.duration.400ms @click="$store.cart.open = false"></div>
        <aside class="absolute inset-y-0 right-0 flex w-full max-w-[28rem] flex-col bg-ivory shadow-2xl"
            x-show="$store.cart.open"
            x-transition:enter="drawer-enter" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="drawer-leave" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
            <div class="flex h-[4.5rem] shrink-0 items-center justify-between border-b border-line px-6">
                <h2 class="font-serif text-2xl">{{ __('Your bag') }} <span class="text-base text-espresso-soft" x-show="$store.cart.count > 0" x-text="'(' + $store.cart.count + ')'"></span></h2>
                <button type="button" class="-mr-2 grid size-11 place-items-center rounded-full hover:bg-cream" @click="$store.cart.open = false" aria-label="{{ __('Close bag') }}"><x-icon name="x" :size="22" /></button>
            </div>
            <div class="relative flex min-h-0 flex-1 flex-col" :class="$store.cart.loading && 'opacity-60'" x-html="$store.cart.html"></div>
        </aside>
    </div>

    {{-- Quick view (content rendered by Blade: storefront/shop/quick-view) --}}
    <div x-cloak x-show="$store.quickView.open" class="fixed inset-0 z-50 grid place-items-end sm:place-items-center sm:p-6" role="dialog" aria-modal="true" aria-label="{{ __('Quick view') }}">
        <div class="absolute inset-0 bg-espresso/45" x-show="$store.quickView.open" x-transition.opacity.duration.400ms @click="$store.quickView.open = false"></div>
        <div class="relative max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-t-[2rem] bg-ivory shadow-2xl sm:rounded-[2rem]"
            x-show="$store.quickView.open"
            x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="translate-y-10 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <button type="button" class="absolute right-4 top-4 z-10 grid size-11 place-items-center rounded-full bg-white/90 hover:bg-white" @click="$store.quickView.open = false" aria-label="Close quick view"><x-icon name="x" /></button>
            <div x-show="$store.quickView.loading" class="grid h-80 place-items-center">
                <span class="size-8 animate-spin rounded-full border-2 border-champagne border-t-espresso"></span>
            </div>
            <div data-quick-view-body x-show="!$store.quickView.loading" x-html="$store.quickView.html"></div>
        </div>
    </div>

    {{-- Toasts --}}
    <div class="pointer-events-none fixed inset-x-0 bottom-5 z-[70] flex flex-col items-center gap-2 px-4" aria-live="polite">
        <template x-for="toast in $store.toast.items" :key="toast.id">
            <div x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="translate-y-4 opacity-0" x-transition:leave="transition duration-300" x-transition:leave-end="opacity-0"
                class="pointer-events-auto flex max-w-md items-center gap-3 rounded-full px-6 py-3.5 text-sm shadow-soft"
                :class="toast.type === 'error' ? 'bg-[#7a2e22] text-white' : 'bg-espresso text-ivory'" role="status">
                <span x-text="toast.message"></span>
                <button type="button" class="opacity-60 hover:opacity-100" @click="$store.toast.dismiss(toast.id)" aria-label="{{ __('Dismiss') }}">&times;</button>
            </div>
        </template>
    </div>

    @if ($supportChatEnabled)
        @include('components.support-chat')
    @endif
    @stack('scripts')
</body>
</html>
