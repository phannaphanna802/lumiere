@extends('layouts.storefront')

@section('title', $activeCategory?->name ?? __('Shop'))
@section('meta_description', $activeCategory?->description ?? __('Shop the complete collection.'))

@php
    $active = collect($filters)->except(['page', 'sort'])->filter(fn ($v) => filled($v));
    $without = fn (string $key) => route('shop.index', collect($filters)->except([$key, 'page'])->filter(fn ($v) => filled($v))->all());
    [$minBound, $maxBound] = $priceBounds;
@endphp

@section('content')
    <section class="shell pb-10 pt-10 lg:pt-16">
        <nav class="text-xs uppercase tracking-[0.2em] text-espresso-soft" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}" class="hover:text-espresso">{{ __('Home') }}</a> <span class="mx-2">/</span>
            <a href="{{ route('shop.index') }}" class="hover:text-espresso">{{ __('Shop') }}</a>
            @if ($activeCategory) <span class="mx-2">/</span> <span class="text-espresso">{{ $activeCategory->name }}</span> @endif
        </nav>
        <div class="mt-6 grid gap-6 lg:grid-cols-2 lg:items-end">
            <h1 class="display" data-split>
                @if (filled($filters['q'] ?? null))
                    {{ __('Results for') }} <em class="font-normal italic">“{{ $filters['q'] }}”</em>
                @else
                    {{ $activeCategory?->name ?? __('The collection') }}
                @endif
            </h1>
            <p class="lead max-w-md lg:justify-self-end" data-reveal>{{ $activeCategory?->description ?? __('Considered skincare for every step of your ritual — cleanse, treat, moisturise and protect.') }}</p>
        </div>
    </section>

    <section class="shell pb-24 lg:pb-32" x-data="{ filtersOpen: false }">
        {{-- toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-4 border-y border-line py-4">
            <div class="flex items-center gap-4">
                <button type="button" class="btn btn-outline btn-sm lg:hidden" @click="filtersOpen = true"><x-icon name="filter" :size="14" /> {{ __('Filters') }} @if ($active->isNotEmpty())({{ $active->count() }})@endif</button>
                <p class="text-sm text-espresso-soft">{{ $products->total() }} {{ $products->total() === 1 ? __('product') : __('products') }}</p>
            </div>
            <form method="GET" action="{{ route('shop.index') }}" class="flex items-center gap-3">
                @foreach ($active as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <label for="sort" class="hidden text-[0.68rem] uppercase tracking-[0.2em] text-espresso-soft sm:block">{{ __('Sort by') }}</label>
                <select id="sort" name="sort" class="field !w-auto !rounded-full !py-2.5 text-sm" onchange="this.form.submit()">
                    @foreach ($sorts as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['sort'] ?? 'newest') === $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-outline btn-sm">{{ __('Apply') }}</button></noscript>
            </form>
        </div>

        @if ($active->isNotEmpty())
            <div class="mt-5 flex flex-wrap items-center gap-2">
                @foreach ($active as $key => $value)
                    @php
                        $label = match ($key) {
                            'q' => __('Search: :query', ['query' => $value]),
                            'category' => $categories->firstWhere('slug', $value)?->name ?? $value,
                            'skin_type' => __('Skin type: :type', ['type' => $skinTypes->firstWhere('slug', $value)?->name ?? $value]),
                            'concern' => $concerns->firstWhere('slug', $value)?->name ?? $value,
                            'min_price' => __('From :amount', ['amount' => money($value)]),
                            'max_price' => __('Up to :amount', ['amount' => money($value)]),
                            'sale' => __('On offer'),
                            default => $value,
                        };
                    @endphp
                    <a href="{{ $without($key) }}" class="chip chip-active" aria-label="{{ __('Remove filter :label', ['label' => $label]) }}">{{ $label }} <x-icon name="x" :size="12" /></a>
                @endforeach
                <a href="{{ route('shop.index') }}" class="ml-2 text-xs underline underline-offset-4">{{ __('Clear all') }}</a>
            </div>
        @endif

        <div class="mt-10 grid gap-12 lg:grid-cols-[15rem_1fr] xl:gap-16">
            {{-- filters: sidebar on desktop, slide-over on mobile --}}
            <div class="filter-panel max-lg:fixed max-lg:inset-0 max-lg:z-50 max-lg:hidden" :class="filtersOpen && 'is-open'">
                <div class="absolute inset-0 bg-espresso/40 lg:hidden" @click="filtersOpen = false"></div>
                <aside class="max-lg:absolute max-lg:inset-y-0 max-lg:left-0 max-lg:w-[min(88vw,22rem)] max-lg:overflow-y-auto max-lg:bg-ivory max-lg:p-6 lg:sticky lg:top-28" aria-label="{{ __('Filters') }}">
                    <div class="mb-6 flex items-center justify-between lg:hidden">
                        <h2 class="font-serif text-2xl">{{ __('Filters') }}</h2>
                        <button type="button" class="grid size-11 place-items-center" @click="filtersOpen = false" aria-label="{{ __('Close filters') }}"><x-icon name="x" /></button>
                    </div>

                    <form method="GET" action="{{ route('shop.index') }}" class="space-y-8">
                        @if (filled($filters['sort'] ?? null))
                            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                        @endif

                        <div>
                            <label for="filter-q" class="field-label">{{ __('Search') }}</label>
                            <div class="relative">
                                <input id="filter-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="80" placeholder="{{ __('Search products') }}" class="field !rounded-full !pl-11">
                                <x-icon name="search" :size="16" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-espresso-soft" />
                            </div>
                        </div>

                        <fieldset>
                            <legend class="field-label">{{ __('Category') }}</legend>
                            <div class="space-y-1">
                                <label class="flex min-h-9 items-center gap-3 text-sm"><input type="radio" name="category" value="" class="check !rounded-full" @checked(blank($filters['category'] ?? null))> {{ __('All categories') }}</label>
                                @foreach ($categories as $category)
                                    <label class="flex min-h-9 items-center gap-3 text-sm"><input type="radio" name="category" value="{{ $category->slug }}" class="check !rounded-full" @checked(($filters['category'] ?? null) === $category->slug)> {{ $category->name }}</label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="field-label">{{ __('Price') }} ({{ setting('currency_symbol', '$') }})</legend>
                            <div class="flex items-center gap-2">
                                <input type="number" name="min_price" min="0" step="1" inputmode="numeric" value="{{ $filters['min_price'] ?? '' }}" placeholder="{{ $minBound }}" aria-label="{{ __('Minimum price') }}" class="field !px-3 !py-2.5 text-sm">
                                <span class="text-espresso-soft">–</span>
                                <input type="number" name="max_price" min="0" step="1" inputmode="numeric" value="{{ $filters['max_price'] ?? '' }}" placeholder="{{ $maxBound }}" aria-label="{{ __('Maximum price') }}" class="field !px-3 !py-2.5 text-sm">
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="field-label">{{ __('Skin type') }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($skinTypes as $skinType)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="skin_type" value="{{ $skinType->slug }}" class="peer sr-only" @checked(($filters['skin_type'] ?? null) === $skinType->slug)>
                                        <span class="chip peer-checked:border-espresso peer-checked:bg-espresso peer-checked:text-ivory peer-focus-visible:ring-2 peer-focus-visible:ring-champagne-deep">{{ $skinType->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="field-label">{{ __('Skin concern') }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($concerns as $concern)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="concern" value="{{ $concern->slug }}" class="peer sr-only" @checked(($filters['concern'] ?? null) === $concern->slug)>
                                        <span class="chip peer-checked:border-espresso peer-checked:bg-espresso peer-checked:text-ivory peer-focus-visible:ring-2 peer-focus-visible:ring-champagne-deep">{{ $concern->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <label class="flex min-h-9 items-center gap-3 text-sm">
                            <input type="checkbox" name="sale" value="1" class="check" @checked($filters['sale'] ?? false)> {{ __('Special offers only') }}
                        </label>

                        <div class="flex gap-3">
                            <button type="submit" class="btn btn-primary btn-sm flex-1">{{ __('Apply') }}</button>
                            <a href="{{ route('shop.index') }}" class="btn btn-outline btn-sm">{{ __('Reset') }}</a>
                        </div>
                    </form>
                </aside>
            </div>

            {{-- grid --}}
            <div>
                @if ($products->isEmpty())
                    <div class="rounded-[2rem] border border-line bg-white px-6 py-24 text-center">
                        <p class="font-serif text-4xl">{{ __('Nothing matches — yet.') }}</p>
                        <p class="lead mx-auto mt-4 max-w-md">{{ __('Try removing a filter or searching for something else.') }}</p>
                        <a href="{{ route('shop.index') }}" class="btn btn-primary mt-8">{{ __('View all products') }}</a>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-x-4 gap-y-12 sm:gap-x-6 xl:grid-cols-3" data-reveal-group>
                        @foreach ($products as $i => $product)
                            <x-product-card :product="$product" :eager="$i < 3" />
                        @endforeach
                    </div>
                    <div class="mt-16">
                        {{ $products->onEachSide(1)->links('partials.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
