@extends('layouts.storefront')

@section('content')
    {{-- ============================================================ 4. 3D HERO --}}
    <section data-hero class="relative -mt-[4.5rem] overflow-hidden pt-[4.5rem] lg:-mt-20 lg:pt-20">
        {{-- animated background --}}
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="orb left-[-10%] top-[8%] size-[38rem] bg-cream"></div>
            <div class="orb right-[-6%] top-[18%] size-[34rem] bg-champagne/20" style="animation-delay:-6s"></div>
            <div class="orb bottom-[-18%] left-[32%] size-[30rem] bg-sage/15" style="animation-delay:-11s"></div>
        </div>

        <div class="shell relative grid min-h-[calc(100svh-2.5rem)] items-center gap-6 pb-14 pt-6 lg:grid-cols-[1.05fr_1fr] lg:gap-4 lg:pb-20">
            <div data-hero-copy class="relative z-10 order-2 max-w-2xl lg:order-1">
                <p class="eyebrow" data-reveal>{{ $hero?->eyebrow }}</p>
                <h1 class="display mt-6" data-split>{{ emphasis($hero?->title ?? setting('store_name')) }}</h1>
                @if ($hero?->subtitle)
                    <p class="lead mt-7 max-w-md" data-reveal data-delay="0.35">{{ $hero->subtitle }}</p>
                @endif
                <div class="mt-9 flex flex-wrap items-center gap-x-7 gap-y-4" data-reveal data-delay="0.5">
                    <a href="{{ $hero?->link ?: route('shop.index') }}" class="btn btn-primary">{{ $hero?->cta_label ?: __('Shop the collection') }} <x-icon name="arrow-right" :size="15" /></a>
                    <a href="{{ route('about') }}" class="link">{{ __('Our philosophy') }}</a>
                </div>

                @if ($heroProduct)
                    <div class="mt-12 hidden max-w-sm items-center gap-4 rounded-3xl border border-line/80 bg-white/70 p-3 pr-5 backdrop-blur-sm sm:flex" data-reveal data-delay="0.65">
                        <img src="{{ $heroProduct->image_url }}" alt="" width="72" height="72" class="size-[4.5rem] rounded-2xl object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="text-[0.6rem] uppercase tracking-[0.24em] text-espresso-soft">{{ __('Shown in 3D') }}</p>
                            <p class="truncate font-serif text-xl">{{ $heroProduct->name }}</p>
                            <x-price :product="$heroProduct" class="!text-sm text-espresso-soft" />
                        </div>
                        <a href="{{ route('products.show', $heroProduct) }}" class="grid size-11 shrink-0 place-items-center rounded-full bg-espresso text-ivory transition hover:scale-105" aria-label="{{ __('View :product', ['product' => $heroProduct->name]) }}">
                            <x-icon name="arrow-up-right" :size="17" />
                        </a>
                    </div>
                @endif
            </div>

            {{-- 3D stage: the photo is the fallback until WebGL is ready (or if it is unavailable). --}}
            <div class="relative order-1 lg:order-2">
                <div data-hero-stage class="stage-3d mx-auto aspect-square w-full max-w-[21rem] sm:max-w-md lg:aspect-[4/5] lg:max-w-none"
                    data-model="{{ $heroProduct?->model_type ?? 'serum' }}"
                    data-color="{{ $heroProduct?->model_color ?? '#FFB703' }}"
                    data-name="{{ $heroProduct?->name ?? setting('store_name') }}">
                    <div class="stage-fallback absolute inset-[9%] overflow-hidden rounded-[50%_50%_2rem_2rem/38%_38%_2rem_2rem]">
                        <img src="{{ $heroProduct?->image_url ?? asset('images/placeholder.svg') }}" alt="{{ $heroProduct?->name }}" class="size-full object-cover" fetchpriority="high" width="1024" height="1024">
                    </div>
                </div>
                <p class="pointer-events-none absolute bottom-0 right-2 hidden items-center gap-2 text-[0.62rem] uppercase tracking-[0.26em] text-espresso-soft lg:flex" data-reveal data-delay="1">
                    <x-icon name="rotate" :size="13" /> {{ __('Move your cursor to explore') }}
                </p>
            </div>
        </div>

        {{-- marquee --}}
        <div class="relative overflow-hidden border-y border-line bg-ivory/60 py-4" aria-hidden="true">
            <div class="marquee font-serif text-xl italic text-espresso-soft">
                @for ($i = 0; $i < 2; $i++)
                    @foreach ($ingredients as $ingredient)
                        <span class="mx-8">{{ $ingredient->name }}</span><span class="text-champagne-deep">✦</span>
                    @endforeach
                    @foreach ($categories as $category)
                        <span class="mx-8">{{ $category->name }}</span><span class="text-champagne-deep">✦</span>
                    @endforeach
                @endfor
            </div>
        </div>
    </section>

    {{-- ============================================================ 5. FEATURED COLLECTIONS --}}
    @if ($collections->isNotEmpty())
        <section class="shell py-24 lg:py-36">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <div>
                    <p class="eyebrow" data-reveal>{{ __('Featured collections') }}</p>
                    <h2 class="heading mt-5 max-w-2xl" data-split>{{ __('Curated for what your skin') }} <em class="font-normal italic">{{ __('needs most') }}</em></h2>
                </div>
                <a href="{{ route('shop.index') }}" class="link self-start lg:self-auto" data-reveal>{{ __('View all products') }}</a>
            </div>

            <div class="mt-14 grid gap-6 md:grid-cols-3" data-reveal-group>
                @foreach ($collections as $i => $collection)
                    <a href="{{ route('shop.index', ['concern' => $collection->slug]) }}" class="group relative block overflow-hidden rounded-[2rem] bg-cream {{ $i === 1 ? 'md:mt-14' : '' }}">
                        <div class="aspect-[3/4] overflow-hidden">
                            <img src="{{ $collection->image_url }}" alt="{{ $collection->name }}" loading="lazy" width="900" height="1200"
                                class="size-full object-cover transition-transform duration-[1600ms] ease-[cubic-bezier(.22,1,.36,1)] group-hover:scale-105">
                        </div>
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-espresso/70 via-espresso/25 to-transparent p-7 pt-24 text-ivory">
                            <p class="text-[0.62rem] uppercase tracking-[0.26em] text-ivory/80">{{ $collection->products_count }} {{ $collection->products_count === 1 ? __('product') : __('products') }}</p>
                            <h3 class="mt-2 font-serif text-4xl">{{ $collection->name }}</h3>
                            <p class="mt-2 max-w-xs text-sm text-ivory/80">{{ $collection->tagline }}</p>
                            <span class="mt-5 inline-flex items-center gap-2 text-[0.66rem] uppercase tracking-[0.24em]">{{ __('Discover') }} <x-icon name="arrow-right" :size="14" class="transition-transform duration-500 group-hover:translate-x-1.5" /></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============================================================ 6. BEST SELLERS --}}
    @if ($bestSellers->isNotEmpty())
        <section class="bg-white py-24 lg:py-32">
            <div class="shell">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="eyebrow" data-reveal>{{ __('Best sellers') }}</p>
                    <h2 class="heading mt-5" data-split>{{ __('The formulas our community') }} <em class="font-normal italic">{{ __('returns to') }}</em></h2>
                </div>
                <div class="mt-14 grid grid-cols-2 gap-x-4 gap-y-12 sm:gap-x-6 lg:grid-cols-4" data-reveal-group>
                    @foreach ($bestSellers as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
                <div class="mt-16 text-center" data-reveal>
                    <a href="{{ route('shop.index', ['sort' => 'popular']) }}" class="btn btn-outline">{{ __('Shop all best sellers') }}</a>
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================================ 7. SHOP BY CATEGORY --}}
    @if ($categories->isNotEmpty())
        <section class="shell py-24 lg:py-36">
            <div class="flex items-end justify-between gap-6">
                <div>
                    <p class="eyebrow" data-reveal>{{ __('Shop by category') }}</p>
                    <h2 class="heading mt-5" data-split>{{ __('Build your') }} <em class="font-normal italic">{{ __('ritual') }}</em></h2>
                </div>
            </div>
            <div class="snap-row -mx-5 mt-12 flex gap-5 overflow-x-auto px-5 sm:-mx-8 sm:px-8 lg:mx-0 lg:grid lg:grid-flow-col lg:auto-cols-fr lg:overflow-visible lg:px-0" data-reveal-group>
                @foreach ($categories as $category)
                    <a href="{{ route('shop.index', ['category' => $category->slug]) }}" class="group w-[44vw] shrink-0 text-center sm:w-[28vw] lg:w-auto">
                        <div class="mx-auto aspect-[3/4] overflow-hidden rounded-t-full rounded-b-[1.5rem] bg-cream">
                            <img src="{{ $category->image_url }}" alt="{{ $category->name }}" loading="lazy" width="600" height="800"
                                class="size-full object-cover transition-transform duration-[1600ms] ease-[cubic-bezier(.22,1,.36,1)] group-hover:scale-110">
                        </div>
                        <h3 class="mt-5 font-serif text-2xl transition-colors group-hover:text-champagne-deep">{{ $category->name }}</h3>
                        <p class="mt-1 text-xs uppercase tracking-[0.2em] text-espresso-soft">{{ $category->products_count }} {{ $category->products_count === 1 ? __('product') : __('products') }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============================================================ 8. STORE STORY --}}
    @if ($story)
        <section class="bg-cream">
            <div class="shell grid items-center gap-12 py-24 lg:grid-cols-2 lg:gap-24 lg:py-36">
                <div class="relative">
                    <div class="aspect-[4/5] overflow-hidden rounded-[2rem]" data-reveal="clip">
                        <img src="{{ $story->image_url }}" alt="" loading="lazy" width="1000" height="1250" class="h-[124%] w-full object-cover" data-parallax="9">
                    </div>
                    <div class="absolute -bottom-8 -right-3 hidden w-44 rounded-3xl bg-ivory p-6 shadow-soft sm:block lg:-right-10" data-reveal data-delay="0.3">
                        <p class="font-serif text-5xl">{{ $ingredients->count() ? '0'.$ingredients->count() : '' }}</p>
                        <p class="mt-2 text-xs leading-relaxed text-espresso-soft">{{ __('hero actives at the heart of every formula') }}</p>
                    </div>
                </div>
                <div>
                    <p class="eyebrow" data-reveal>{{ $story->eyebrow }}</p>
                    <h2 class="heading mt-5" data-split>{{ emphasis($story->title) }}</h2>
                    <p class="lead mt-7 max-w-lg whitespace-pre-line" data-reveal>{{ $story->subtitle }}</p>
                    <div class="mt-10" data-reveal>
                        <a href="{{ $story->link ?: route('about') }}" class="btn btn-outline">{{ $story->cta_label ?: __('Read our story') }}</a>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================================ 9. BENEFITS --}}
    @php
        $threshold = (float) setting('free_shipping_threshold', 0);
        $benefits = [
            ['icon' => 'leaf', 'title' => 'Clean, considered formulas', 'text' => 'No parabens, sulphates or synthetic fragrance — only what your skin can use.'],
            ['icon' => 'shield', 'title' => 'Dermatologist tested', 'text' => 'Every formula is tested for sensitive skin before it earns our name.'],
            ['icon' => 'truck', 'title' => $threshold > 0 ? __('Free delivery over :amount', ['amount' => money($threshold)]) : __('Careful delivery'), 'text' => __('Standard delivery in :eta, packed plastic-free.', ['eta' => setting('delivery_standard_eta', '2-4 business days')])],
            ['icon' => 'refresh', 'title' => __(':days-day returns', ['days' => setting('return_window_days', 14)]), 'text' => __('Not in love? Request a return from your account, no questions asked.')],
        ];
    @endphp
    <section class="shell py-24 lg:py-32">
        <div class="grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-4" data-reveal-group>
            @foreach ($benefits as $benefit)
                <div class="border-t border-espresso/15 pt-7">
                    <span class="grid size-12 place-items-center rounded-full bg-cream text-champagne-deep"><x-icon :name="$benefit['icon']" /></span>
                    <h3 class="mt-6 font-serif text-2xl">{{ __($benefit['title']) }}</h3>
                    <p class="mt-3 text-sm leading-relaxed text-espresso-soft">{{ __($benefit['text']) }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============================================================ 10. FEATURED INGREDIENTS --}}
    @if ($ingredients->isNotEmpty())
        <section class="bg-white py-24 lg:py-36">
            <div class="shell grid gap-14 lg:grid-cols-[0.8fr_1.2fr] lg:gap-24">
                <div class="lg:sticky lg:top-32 lg:self-start">
                    <p class="eyebrow" data-reveal>{{ __('Featured ingredients') }}</p>
                    <h2 class="heading mt-5" data-split>{{ __('Proven actives,') }} <em class="font-normal italic">{{ __('gently delivered') }}</em></h2>
                    <p class="lead mt-7 max-w-md" data-reveal>{{ __('We formulate with a short list of ingredients backed by published research, at concentrations that work.') }}</p>
                </div>
                <ol class="divide-y divide-line border-y border-line" data-reveal-group>
                    @foreach ($ingredients as $i => $ingredient)
                        <li class="group grid gap-4 py-9 sm:grid-cols-[4rem_1fr_auto] sm:items-start sm:gap-8">
                            <span class="font-serif text-3xl text-champagne-deep">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <div>
                                <h3 class="font-serif text-3xl sm:text-4xl">{{ $ingredient->name }}</h3>
                                <p class="mt-2 text-[0.68rem] uppercase tracking-[0.24em] text-sage-deep">{{ $ingredient->benefit }}</p>
                                <p class="mt-4 max-w-xl text-sm leading-relaxed text-espresso-soft">{{ $ingredient->description }}</p>
                            </div>
                            @if ($ingredient->image)
                                <img src="{{ $ingredient->image_url }}" alt="" loading="lazy" width="160" height="160" class="size-24 rounded-full object-cover transition-transform duration-700 group-hover:scale-105 sm:size-28">
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    {{-- ============================================================ 11. TESTIMONIALS --}}
    @if ($testimonials->isNotEmpty())
        <section class="overflow-hidden py-24 lg:py-36" x-data="slider">
            <div class="shell">
                <div class="flex items-end justify-between gap-6">
                    <div>
                        <p class="eyebrow" data-reveal>{{ __('Testimonials') }}</p>
                        <h2 class="heading mt-5" data-split>{{ __('Loved, in their') }} <em class="font-normal italic">{{ __('own words') }}</em></h2>
                    </div>
                    <div class="hidden gap-2 sm:flex">
                        <button type="button" @click="step(-1)" :disabled="atStart" class="grid size-12 place-items-center rounded-full border border-espresso/25 transition hover:bg-espresso hover:text-ivory disabled:opacity-30" aria-label="{{ __('Previous testimonials') }}"><x-icon name="arrow-left" :size="17" /></button>
                        <button type="button" @click="step(1)" :disabled="atEnd" class="grid size-12 place-items-center rounded-full border border-espresso/25 transition hover:bg-espresso hover:text-ivory disabled:opacity-30" aria-label="{{ __('Next testimonials') }}"><x-icon name="arrow-right" :size="17" /></button>
                    </div>
                </div>
            </div>
            <div class="shell mt-12">
                <div x-ref="track" @scroll.passive.debounce.50ms="update()" class="snap-row -mx-5 flex gap-6 overflow-x-auto px-5 sm:-mx-8 sm:px-8 lg:-mx-12 lg:px-12" data-reveal-group>
                    @foreach ($testimonials as $review)
                        <figure class="flex w-[84vw] shrink-0 flex-col rounded-[2rem] border border-line bg-white p-8 sm:w-[26rem] sm:p-10">
                            <x-stars :rating="$review->rating" />
                            <blockquote class="mt-6 flex-1 font-serif text-[1.55rem] leading-snug">“{{ Str::limit($review->body, 190) }}”</blockquote>
                            <figcaption class="mt-8 flex items-center gap-4 border-t border-line pt-6">
                                <span class="grid size-11 place-items-center rounded-full bg-cream font-serif text-lg">{{ Str::upper(Str::substr($review->user?->name ?? 'L', 0, 1)) }}</span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium">{{ $review->user?->name ?? __('Skincare customer') }}</span>
                                    @if ($review->product)
                                        <a href="{{ route('products.show', $review->product) }}" class="block truncate text-xs text-espresso-soft hover:text-espresso">{{ __('on') }} {{ $review->product->name }}@if ($review->is_verified_purchase) · {{ __('Verified buyer') }} @endif</a>
                                    @endif
                                </span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================================ 12. PROMO BANNER --}}
    @if ($promo)
        <section class="shell pb-24 lg:pb-36">
            <div class="relative grid overflow-hidden rounded-[2.5rem] bg-sage/45 lg:grid-cols-2" data-reveal="scale">
                <div class="promo-copy flex flex-col justify-center p-9 sm:p-14 lg:p-20">
                    <p class="eyebrow text-espresso/70">{{ $promo->eyebrow }}</p>
                    <h2 class="heading mt-5">{{ emphasis($promo->title) }}</h2>
                    <p class="lead mt-6 max-w-md text-espresso/75">{{ $promo->subtitle }}</p>
                    <div class="mt-9">
                        <a href="{{ $promo->link ?: route('shop.index') }}" class="btn btn-primary">{{ $promo->cta_label ?: __('Shop now') }}</a>
                    </div>
                </div>
                <div class="relative min-h-[20rem] overflow-hidden lg:min-h-[34rem]">
                    <img src="{{ $promo->image_url }}" alt="" loading="lazy" width="1200" height="1200" class="absolute inset-0 h-[118%] w-full object-cover" data-parallax="7">
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================================ 14. SOCIAL GALLERY --}}
    @if ($gallery->isNotEmpty())
        <section class="pb-24 lg:pb-32">
            <div class="shell flex flex-col items-center text-center">
                <p class="eyebrow" data-reveal>{{ __('Follow the ritual') }}</p>
                <h2 class="heading mt-5" data-split>{{ '@'.Str::of(setting('store_name'))->lower()->ascii()->replace(' ', '') }}</h2>
                @if (setting('social_instagram'))
                    <a href="{{ setting('social_instagram') }}" target="_blank" rel="noopener noreferrer" class="link mt-6" data-reveal>{{ __('Follow us on Instagram') }}</a>
                @endif
            </div>
            <div class="mt-12 grid grid-cols-2 gap-2 px-2 sm:grid-cols-3 lg:grid-cols-6" data-reveal-group>
                @foreach ($gallery as $item)
                    <a href="{{ route('products.show', $item) }}" class="group relative block aspect-square overflow-hidden rounded-2xl bg-cream">
                        <img src="{{ $item->hover_image_url ?? $item->image_url }}" alt="{{ $item->name }}" loading="lazy" width="600" height="600" class="size-full object-cover transition-transform duration-[1400ms] group-hover:scale-110">
                        <span class="absolute inset-0 grid place-items-center bg-espresso/0 text-ivory opacity-0 transition duration-500 group-hover:bg-espresso/35 group-hover:opacity-100">
                            <x-icon name="instagram" :size="26" />
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
