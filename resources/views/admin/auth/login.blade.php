<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#F7F5F2">
    <title>Admin sign in · {{ setting('store_name', config('app.name')) }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.theme-bootstrap')
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="grid min-h-screen place-items-center px-4 py-10">
    <button x-data="themeToggle" x-cloak type="button" @click="toggle()"
        :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
        :aria-pressed="isDark.toString()" title="Toggle color theme"
        class="a-icon-btn fixed right-4 top-4 z-10 size-10 rounded-xl border border-line bg-white shadow-card">
        <span x-show="!isDark"><x-icon name="moon" size="18" /></span>
        <span x-show="isDark"><x-icon name="sun" size="18" /></span>
    </button>
    <main class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <span class="mx-auto grid size-12 place-items-center rounded-xl bg-brand text-2xl text-white" style="font-family: Georgia, serif">{{ Str::substr(setting('store_name', config('app.name')), 0, 1) }}</span>
            <h1 class="mt-5 text-xl font-semibold">Admin dashboard</h1>
            <p class="mt-1 text-[0.84rem] text-ink-soft">Sign in to manage {{ setting('store_name', config('app.name')) }}</p>
        </div>

        <div class="a-card p-6">
            @if (session('status'))
                <p role="status" class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-900">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="mb-4 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-900">{{ session('error') }}</p>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4">
                @csrf
                <x-admin.field name="email" type="email" label="E-mail" required autofocus autocomplete="username" />
                <x-admin.field name="password" type="password" label="Password" required autocomplete="current-password" />
                <label class="flex items-center gap-2.5 text-[0.82rem]">
                    <input type="checkbox" name="remember" value="1" class="a-check"> Keep me signed in
                </label>
                <button type="submit" class="a-btn a-btn-primary h-10 w-full">Sign in</button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-ink-faint">
            Staff access only. <a href="{{ route('home') }}" class="a-link">Back to the store</a>
        </p>
    </main>
</body>
</html>
