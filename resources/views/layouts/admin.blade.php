<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#F7F5F2">
    <title>@yield('title', 'Dashboard') · {{ setting('store_name', config('app.name')) }} Admin</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.theme-bootstrap')
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @stack('head')
</head>
@php
    // Sidebar definition: [route, label, icon, permission, pattern used for the "active" state].
    $navigation = [
        'Overview' => [
            ['admin.dashboard', 'Dashboard', 'grid', 'dashboard.view', 'admin.dashboard'],
            ['admin.reports.index', 'Reports', 'chart', 'reports.view', 'admin.reports.*'],
        ],
        'Sales' => [
            ['admin.orders.index', 'Orders', 'bag', 'orders.manage', 'admin.orders.*'],
            ['admin.customers.index', 'Customers', 'users', 'customers.manage', 'admin.customers.*'],
            ['admin.coupons.index', 'Coupons', 'percent', 'coupons.manage', 'admin.coupons.*'],
            ['admin.reviews.index', 'Reviews', 'star', 'reviews.manage', 'admin.reviews.*'],
        ],
        'Catalog' => [
            ['admin.products.index', 'Products', 'box', 'products.manage', 'admin.products.*'],
            ['admin.categories.index', 'Categories', 'layers', 'categories.manage', 'admin.categories.*'],
            ['admin.attributes.index', 'Attributes', 'droplet', 'products.manage', 'admin.attributes.*', ['type' => 'ingredients']],
            ['admin.inventory.index', 'Inventory', 'cube', 'inventory.manage', 'admin.inventory.*'],
        ],
        'Content' => [
            ['admin.banners.index', 'Banners & hero', 'image', 'content.manage', 'admin.banners.*'],
            ['admin.faqs.index', 'FAQ', 'help', 'content.manage', 'admin.faqs.*'],
            ['admin.pages.index', 'Pages', 'file', 'content.manage', 'admin.pages.*'],
            ['admin.contact.edit', 'Contact info', 'phone', 'content.manage', 'admin.contact.*'],
            ['admin.messages.index', 'Messages', 'message', 'content.manage', 'admin.messages.*'],
            ['admin.subscribers.index', 'Subscribers', 'mail', 'content.manage', 'admin.subscribers.*'],
        ],
        'System' => [
            ['admin.settings.edit', 'Settings', 'settings', 'settings.manage', 'admin.settings.*'],
            ['admin.ai-support.edit', 'AI support', 'message', 'settings.manage', 'admin.ai-support.*'],
            ['admin.users.index', 'Users', 'shield', 'users.manage', 'admin.users.*'],
            ['admin.roles.index', 'Roles & permissions', 'key', 'users.manage', 'admin.roles.*'],
            ['admin.activity', 'Activity log', 'activity', 'users.manage', 'admin.activity'],
        ],
    ];
@endphp
<body x-data="adminShell" :class="{ 'sidebar-collapsed': collapsed, 'overflow-hidden': mobileOpen }" class="min-h-screen">
    <a href="#admin-content" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-brand focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    {{-- Mobile backdrop --}}
    <div x-cloak x-show="mobileOpen" x-transition.opacity @click="mobileOpen = false" class="fixed inset-0 z-30 bg-ink/40 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside class="a-sidebar fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-line bg-white lg:translate-x-0"
           :class="{ '!translate-x-0': mobileOpen }" aria-label="Admin navigation">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-line px-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 overflow-hidden">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand font-serif text-lg text-white" style="font-family: Georgia, serif">{{ Str::substr(setting('store_name', config('app.name')), 0, 1) }}</span>
                <span class="a-brand-text min-w-0">
                    <span class="block truncate text-[0.9rem] font-semibold leading-tight">{{ setting('store_name', config('app.name')) }}</span>
                    <span class="block text-[0.68rem] uppercase tracking-[0.14em] text-ink-faint">Admin</span>
                </span>
            </a>
            <button type="button" class="a-icon-btn ml-auto lg:hidden" @click="mobileOpen = false" aria-label="Close menu"><x-icon name="x" size="18" /></button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 pb-6">
            @foreach ($navigation as $group => $links)
                @php $visible = collect($links)->filter(fn ($link) => $adminUser?->can($link[3])); @endphp
                @continue($visible->isEmpty())
                <p class="a-nav-label">{{ $group }}</p>
                <ul class="space-y-0.5">
                    @foreach ($visible as $link)
                        <li>
                            <a href="{{ route($link[0], $link[5] ?? []) }}" class="a-nav-link" title="{{ $link[1] }}"
                               @if (request()->routeIs($link[4])) aria-current="page" @endif>
                                <x-icon :name="$link[2]" size="17" />
                                <span class="a-nav-text truncate">{{ $link[1] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-line p-3">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="a-nav-link" title="View storefront">
                <x-icon name="external" size="17" /><span class="a-nav-text">View storefront</span>
            </a>
        </div>
    </aside>

    <div class="a-main flex min-h-screen flex-col lg:pl-64">
        {{-- Top bar --}}
        <header class="a-topbar sticky top-0 z-20 flex h-16 shrink-0 items-center gap-2 border-b border-line bg-white/95 px-3 backdrop-blur sm:gap-3 sm:px-6">
            <button type="button" class="a-icon-btn" @click="toggle()" aria-label="Toggle navigation"><x-icon name="sidebar" size="18" /></button>

            <form action="{{ route('admin.search') }}" method="GET" role="search" class="relative min-w-0 flex-1 sm:max-w-md">
                <label for="admin-search" class="sr-only">Search</label>
                <x-icon name="search" size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-faint" />
                <input id="admin-search" type="search" name="q" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" maxlength="80"
                       placeholder="Search orders, products, customers…" class="a-input !bg-stone-50 pl-9">
            </form>

            <div class="ml-auto flex items-center gap-1 sm:gap-2">
                <button x-data="themeToggle" x-cloak type="button" @click="toggle()"
                    :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                    :aria-pressed="isDark.toString()" title="Toggle color theme" class="a-icon-btn">
                    <span x-show="!isDark"><x-icon name="moon" size="18" /></span>
                    <span x-show="isDark"><x-icon name="sun" size="18" /></span>
                </button>
                {{-- Notification centre --}}
                <div class="relative" x-data="dropdown" @keydown.escape="close()" @click.outside="close()">
                    <button type="button" class="a-icon-btn relative" @click="toggle()" :aria-expanded="open" aria-label="Notifications ({{ $unreadCount }} unread)">
                        <x-icon name="bell" size="18" />
                        @if ($unreadCount > 0)
                            <span class="absolute -right-0.5 -top-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-rose-600 px-1 text-[0.6rem] font-semibold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                        @endif
                    </button>
                    <div x-cloak x-show="open" x-transition.origin.top.right class="absolute right-0 top-11 w-[min(22rem,calc(100vw-1.5rem))] overflow-hidden rounded-xl border border-line bg-white shadow-pop">
                        <div class="flex items-center justify-between border-b border-line px-4 py-3">
                            <p class="font-semibold">Notifications</p>
                            @if ($unreadCount > 0)
                                <form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf
                                    <button type="submit" class="text-xs font-medium text-accent hover:underline">Mark all as read</button>
                                </form>
                            @endif
                        </div>
                        <ul class="max-h-80 divide-y divide-line overflow-y-auto">
                            @forelse ($unreadNotifications as $notification)
                                <li>
                                    <a href="{{ route('admin.notifications.open', $notification->id) }}" class="flex gap-3 px-4 py-3 transition hover:bg-stone-50">
                                        <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-full bg-accent-soft text-accent"><x-icon :name="$notification->data['icon'] ?? 'bell'" size="15" /></span>
                                        <span class="min-w-0">
                                            <span class="block truncate text-[0.82rem] font-medium">{{ $notification->data['title'] ?? 'Notification' }}</span>
                                            <span class="line-clamp-2 block text-xs text-ink-soft">{{ $notification->data['message'] ?? '' }}</span>
                                            <span class="mt-0.5 block text-[0.68rem] text-ink-faint">{{ $notification->created_at->diffForHumans() }}</span>
                                        </span>
                                    </a>
                                </li>
                            @empty
                                <li class="px-4 py-8 text-center text-xs text-ink-soft">You are all caught up.</li>
                            @endforelse
                        </ul>
                        <a href="{{ route('admin.notifications.index') }}" class="block border-t border-line px-4 py-2.5 text-center text-xs font-medium hover:bg-stone-50">View all notifications</a>
                    </div>
                </div>

                {{-- Profile --}}
                <div class="relative" x-data="dropdown" @keydown.escape="close()" @click.outside="close()">
                    <button type="button" class="flex items-center gap-2 rounded-lg p-1 pr-2 transition hover:bg-stone-100" @click="toggle()" :aria-expanded="open" aria-label="Account menu">
                        <span class="grid size-8 place-items-center rounded-full bg-brand text-xs font-semibold text-white">{{ $adminUser?->initials }}</span>
                        <span class="hidden text-left leading-tight md:block">
                            <span class="block max-w-40 truncate text-[0.8rem] font-medium">{{ $adminUser?->name }}</span>
                            <span class="block text-[0.68rem] text-ink-faint">{{ $adminUser?->roles->first()?->name }}</span>
                        </span>
                        <x-icon name="chevron-down" size="14" class="hidden text-ink-faint md:block" />
                    </button>
                    <div x-cloak x-show="open" x-transition.origin.top.right class="absolute right-0 top-11 w-56 overflow-hidden rounded-xl border border-line bg-white py-1 shadow-pop">
                        <div class="border-b border-line px-4 py-3">
                            <p class="truncate text-[0.82rem] font-medium">{{ $adminUser?->name }}</p>
                            <p class="truncate text-xs text-ink-soft">{{ $adminUser?->email }}</p>
                        </div>
                        <a href="{{ route('admin.account') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-[0.82rem] hover:bg-stone-50"><x-icon name="lock" size="15" /> My account &amp; password</a>
                        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="flex items-center gap-2.5 px-4 py-2.5 text-[0.82rem] hover:bg-stone-50"><x-icon name="external" size="15" /> View storefront</a>
                        <form method="POST" action="{{ route('admin.logout') }}" class="border-t border-line">@csrf
                            <button type="submit" class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-[0.82rem] text-rose-700 hover:bg-rose-50"><x-icon name="logout" size="15" /> Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="admin-content" class="mx-auto w-full max-w-[1400px] flex-1 px-3 py-6 sm:px-6 lg:py-8">
            {{-- Page header --}}
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    @hasSection('back')
                        <div class="mb-2 text-xs text-ink-soft">@yield('back')</div>
                    @endif
                    <h1 class="text-[1.4rem] font-semibold leading-tight">@yield('heading', View::yieldContent('title', 'Dashboard'))</h1>
                    @hasSection('subtitle')
                        <p class="mt-1 text-[0.84rem] text-ink-soft">@yield('subtitle')</p>
                    @endif
                </div>
                @hasSection('actions')
                    <div class="flex flex-wrap items-center gap-2">@yield('actions')</div>
                @endif
            </div>

            {{-- Flash messages --}}
            @if (session('success'))
                <div role="status" class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[0.84rem] text-emerald-900">
                    <x-icon name="check-circle" size="17" class="mt-0.5" /> <p>{{ session('success') }}</p>
                </div>
            @endif
            @if (session('error'))
                <div role="alert" class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-[0.84rem] text-rose-900">
                    <x-icon name="alert" size="17" class="mt-0.5" /> <p>{{ session('error') }}</p>
                </div>
            @endif
            @if ($errors->any() || $errors->password->any())
                <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-[0.84rem] text-rose-900">
                    <p class="flex items-center gap-2 font-medium"><x-icon name="alert" size="17" /> Please check the form — {{ $errors->count() + $errors->password->count() }} {{ Str::plural('field', $errors->count() + $errors->password->count()) }} need attention.</p>
                    <ul class="mt-2 list-disc space-y-0.5 pl-9 text-xs">
                        @foreach (array_merge($errors->all(), $errors->password->all()) as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-line px-6 py-4 text-center text-xs text-ink-faint">
            {{ setting('store_name', config('app.name')) }} · Admin dashboard · Laravel {{ app()->version() }}
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
