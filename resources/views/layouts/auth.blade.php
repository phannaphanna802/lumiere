<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ setting('store_name', config('app.name')) }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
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
                <p class="font-serif text-4xl leading-tight xl:text-5xl">@yield('quote', 'Your ritual, saved. Orders, favourites and addresses in one calm place.')</p>
            </blockquote>
        </aside>

        <main class="flex flex-col px-6 py-10 sm:px-12 lg:px-20">
            <div class="flex items-center justify-between lg:justify-end">
                <a href="{{ route('home') }}" class="lg:hidden" aria-label="Home"><x-logo small /></a>
                <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-2 text-xs uppercase tracking-[0.2em] text-espresso-soft hover:text-espresso"><x-icon name="arrow-left" :size="14" /> Back to store</a>
            </div>

            <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-12">
                @if (session('status'))
                    <p class="mb-8 flex items-start gap-3 rounded-2xl bg-sage/20 px-5 py-4 text-sm" role="status"><x-icon name="check-circle" :size="18" class="mt-0.5 text-sage-deep" /> {{ session('status') }}</p>
                @endif
                @if (session('error'))
                    <p class="mb-8 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800" role="alert">{{ session('error') }}</p>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
