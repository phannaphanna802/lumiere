<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#F7F5F2">
    <title>@yield('title') · {{ setting('store_name', config('app.name')) }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.theme-bootstrap')
    <script>document.documentElement.classList.add('js', 'intro-done');</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" data-cart-count="0" data-cart-drawer-url="{{ route('cart.drawer') }}">
    <div class="grid min-h-screen lg:grid-cols-[1fr_1.05fr]">
        {{-- editorial panel --}}
        <aside class="relative hidden overflow-hidden bg-cream lg:block">
            <img src="{{ asset('images/auth.jpg') }}" alt="" class="absolute inset-0 size-full object-cover" width="1200" height="1600">
            <div class="absolute inset-0 bg-gradient-to-t from-espresso/55 via-transparent to-transparent"></div>
            <a href="{{ route('home') }}" class="absolute left-12 top-10 text-espresso" aria-label="Home"><x-logo class="!items-start" /></a>
            <blockquote class="absolute inset-x-12 bottom-12 text-ivory">
                <p class="font-serif text-4xl leading-tight xl:text-5xl">{{ __(trim($__env->yieldContent('quote', 'Your ritual, saved. Orders, favourites and addresses in one calm place.'))) }}</p>
            </blockquote>
        </aside>

        <main class="flex flex-col px-6 py-10 sm:px-12 lg:px-20">
            <div class="flex items-center justify-between lg:justify-end">
                <a href="{{ route('home') }}" class="lg:hidden" aria-label="Home"><x-logo small /></a>
                <div class="flex items-center gap-2">
                    <x-locale-switcher />
                    <button x-data="themeToggle" x-cloak type="button" @click="toggle()"
                        :aria-label="isDark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'"
                        :aria-pressed="isDark.toString()" title="{{ __('Toggle color theme') }}"
                        class="grid size-11 place-items-center rounded-full transition hover:bg-cream">
                        <span x-show="!isDark"><x-icon name="moon" /></span>
                        <span x-show="isDark"><x-icon name="sun" /></span>
                    </button>
                    <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-2 text-xs uppercase tracking-[0.2em] text-espresso-soft hover:text-espresso"><x-icon name="arrow-left" :size="14" /> {{ __('Back to store') }}</a>
                </div>
            </div>

            <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-12">
                @if (session('status'))
                    <p class="mb-8 flex items-start gap-3 rounded-2xl bg-sage/20 px-5 py-4 text-sm" role="status"><x-icon name="check-circle" :size="18" class="mt-0.5 text-sage-deep" /> {{ __(session('status')) }}</p>
                @endif
                @if (session('error'))
                    <p class="mb-8 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800" role="alert">{{ __(session('error')) }}</p>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
