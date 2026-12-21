@extends('layouts.storefront')

@section('title', $product->meta_title ?: $product->name)
{{-- The value must never be null: @section('name', null) would open a block section that is never closed. --}}
@section('meta_description', (string) ($product->meta_description ?: $product->short_description ?: $product->name.' by '.setting('store_name', 'LUMIÈRE')))

@php
    $images = $product->images->map(fn ($image) => ['url' => $image->url, 'alt' => $image->alt ?: $product->name])->values();
    if ($images->isEmpty()) {
        $images = collect([['url' => $product->image_url, 'alt' => $product->name]]);
    }
    $has3d = $product->has3dModel();
    $inWishlist = app(\App\Services\WishlistService::class)->has($product);
    $totalReviews = (int) $ratingBreakdown->sum();
@endphp

@section('content')
    <div class="shell pt-8 lg:pt-12">
        <nav class="text-xs uppercase tracking-[0.2em] text-espresso-soft" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-espresso">Home</a> <span class="mx-2">/</span>
            <a href="{{ route('shop.index') }}" class="hover:text-espresso">Shop</a> <span class="mx-2">/</span>
            @if ($product->category)
                <a href="{{ route('shop.index', ['category' => $product->category->slug]) }}" class="hover:text-espresso">{{ $product->category->name }}</a> <span class="mx-2">/</span>
            @endif
            <span class="text-espresso">{{ $product->name }}</span>
        </nav>
    </div>

    <section class="shell grid gap-10 pb-20 pt-8 lg:grid-cols-[1.1fr_1fr] lg:gap-16 lg:pb-28 xl:gap-24">
        {{-- ============================== gallery + zoom + 3D viewer --}}
        <div x-data="gallery(@js($images), @js($has3d))" class="lg:sticky lg:top-28 lg:self-start">
            <div class="flex flex-col-reverse gap-4 sm:flex-row">
                <div class="snap-row flex gap-3 overflow-x-auto sm:w-20 sm:flex-col sm:overflow-visible" role="tablist" aria-label="Product images">
                    @foreach ($images as $i => $image)
                        <button type="button" role="tab" @click="select({{ $i }})" :aria-selected="(mode === 'photo' && active === {{ $i }}).toString()"
                            class="size-[4.5rem] shrink-0 overflow-hidden rounded-2xl border-2 bg-cream transition sm:size-20"
                            :class="mode === 'photo' && active === {{ $i }} ? 'border-espresso' : 'border-transparent opacity-70 hover:opacity-100'">
                            <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }} – image {{ $i + 1 }}" class="size-full object-cover" width="160" height="160" loading="lazy">
                        </button>
                    @endforeach
                    @if ($has3d)
                        <button type="button" role="tab" @click="show3d()" :aria-selected="(mode === '3d').toString()"
                            class="grid size-[4.5rem] shrink-0 place-items-center rounded-2xl border-2 bg-cream text-espresso transition sm:size-20"
                            :class="mode === '3d' ? 'border-espresso' : 'border-transparent hover:border-champagne'">
                            <span class="flex flex-col items-center gap-1 text-[0.58rem] font-medium uppercase tracking-[0.18em]"><x-icon name="cube" :size="20" /> 3D view</span>
                        </button>
                    @endif
                </div>

                <div class="relative flex-1 overflow-hidden rounded-[2rem] bg-cream">
                    {{-- photo with hover zoom --}}
                    <div x-show="mode === 'photo'" class="zoom-frame aspect-square sm:aspect-[4/5]" :class="zoomed && 'is-zoomed'"
                        @mouseenter="zoomed = true" @mouseleave="zoomed = false" @mousemove="move($event)" @click="zoomed = !zoomed">
                        <img src="{{ $images[0]['url'] }}" :src="images[active].url" alt="{{ $images[0]['alt'] }}" :alt="images[active].alt"
                            :style="{ transformOrigin: origin }" class="size-full object-cover" width="1024" height="1280" fetchpriority="high">
                    </div>
                    <span x-show="mode === 'photo'" class="pointer-events-none absolute bottom-4 left-4 hidden items-center gap-2 rounded-full bg-white/85 px-3.5 py-2 text-[0.6rem] uppercase tracking-[0.2em] backdrop-blur lg:flex"><x-icon name="zoom" :size="13" /> Hover to zoom</span>

                    {{-- interactive 3D viewer (Three.js is downloaded only when this tab is opened) --}}
                    @if ($has3d)
                        <div x-show="mode === '3d'" x-cloak class="aspect-square sm:aspect-[4/5]">
                            <div data-viewer-stage data-interactive tabindex="0" class="stage-3d size-full"
                                data-model="{{ $product->model_type }}" data-color="{{ $product->model_color }}" data-name="{{ $product->name }}"
                                aria-label="Interactive 3D view of {{ $product->name }}. Drag to rotate.">
                                <div class="stage-fallback absolute inset-0 grid place-items-center">
                                    <span class="size-8 animate-spin rounded-full border-2 border-champagne border-t-espresso [.is-fallback_&]:hidden"></span>
                                    <p class="hidden px-8 text-center text-sm text-espresso-soft [.is-fallback_&]:block">3D preview is not available on this device. Please use the photo gallery.</p>
                                </div>
                            </div>
                            <span class="pointer-events-none absolute bottom-4 left-1/2 flex -translate-x-1/2 items-center gap-2 whitespace-nowrap rounded-full bg-white/85 px-3.5 py-2 text-[0.6rem] uppercase tracking-[0.2em] backdrop-blur"><x-icon name="rotate" :size="13" /> Drag to rotate</span>
                        </div>
                    @endif

                    @if ($product->is_on_sale && ! $product->hasVariants())
                        <span class="tag absolute left-4 top-4 bg-white text-[#9a4a35]">−{{ $product->discount_percent }}%</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- ============================== details --}}
        <div>
            <p class="eyebrow">{{ $product->category?->name }}</p>
            <h1 class="mt-4 font-serif text-5xl leading-[1.05] sm:text-6xl" data-split>{{ $product->name }}</h1>

            <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                @if ($product->rating_count > 0)
                    <a href="#reviews" class="flex items-center gap-2"><x-stars :rating="$product->rating_avg" /> <span class="underline underline-offset-4">{{ number_format((float) $product->rating_avg, 1) }} · {{ $product->rating_count }} {{ Str::plural('review', $product->rating_count) }}</span></a>
                @else
                    <a href="#reviews" class="text-espresso-soft underline underline-offset-4">Be the first to review</a>
                @endif
                <span class="text-espresso-soft">SKU {{ $product->sku }}</span>
            </div>

            <p class="lead mt-6">{{ $product->short_description }}</p>

            <div class="mt-8 border-t border-line pt-8">
                @include('partials.purchase-form', ['product' => $product])
            </div>

            <div class="mt-4" x-data="wishlist(@js($inWishlist), '{{ route('wishlist.toggle', $product->id) }}', '{{ route('login') }}')">
                <button type="button" @click="toggle()" :disabled="busy" class="flex min-h-11 items-center gap-2.5 text-sm text-espresso-soft transition hover:text-espresso">
                    <svg width="17" height="17" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" :fill="active ? 'currentColor' : 'none'" fill="{{ $inWishlist ? 'currentColor' : 'none' }}" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    <span x-text="active ? 'Saved to your wishlist' : 'Add to wishlist'">{{ $inWishlist ? 'Saved to your wishlist' : 'Add to wishlist' }}</span>
                </button>
            </div>

            {{-- skin types & concerns --}}
            @if ($product->skinTypes->isNotEmpty() || $product->concerns->isNotEmpty())
                <dl class="mt-8 grid gap-6 border-t border-line pt-8 sm:grid-cols-2">
                    @if ($product->skinTypes->isNotEmpty())
                        <div>
                            <dt class="field-label">Suitable skin types</dt>
                            <dd class="flex flex-wrap gap-2">
                                @foreach ($product->skinTypes as $skinType)
                                    <a href="{{ route('shop.index', ['skin_type' => $skinType->slug]) }}" class="chip hover:border-espresso">{{ $skinType->name }}</a>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                    @if ($product->concerns->isNotEmpty())
                        <div>
                            <dt class="field-label">Targets</dt>
                            <dd class="flex flex-wrap gap-2">
                                @foreach ($product->concerns as $concern)
                                    <a href="{{ route('shop.index', ['concern' => $concern->slug]) }}" class="chip hover:border-espresso">{{ $concern->name }}</a>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                </dl>
            @endif

            {{-- accordions --}}
            <div class="mt-8 divide-y divide-line border-y border-line" x-data="{ open: 'description' }">
                @php
                    $panels = array_filter([
                        'description' => 'Description',
                        'benefits' => filled($product->benefits) ? 'Benefits' : null,
                        'ingredients' => ($product->ingredients->isNotEmpty() || filled($product->ingredients_list)) ? 'Ingredients' : null,
                        'usage' => filled($product->usage_instructions) ? 'How to use' : null,
                        'delivery' => 'Delivery & returns',
                    ]);
                @endphp
                @foreach ($panels as $key => $label)
                    <div>
                        <button type="button" class="flex min-h-16 w-full items-center justify-between gap-4 text-left" @click="open = open === '{{ $key }}' ? null : '{{ $key }}'" :aria-expanded="(open === '{{ $key }}').toString()">
                            <span class="font-serif text-2xl">{{ $label }}</span>
                            <x-icon name="plus" :size="18" class="transition-transform duration-500" x-bind:class="open === '{{ $key }}' && 'rotate-45'" />
                        </button>
                        <div x-show="open === '{{ $key }}'" @if ($key !== 'description') x-cloak @endif class="pb-7 text-[0.95rem] leading-relaxed text-espresso-soft">
                            @switch($key)
                                @case('description')
                                    <div class="space-y-4 whitespace-pre-line">{{ $product->description }}</div>
                                    @break
                                @case('benefits')
                                    <ul class="space-y-3">
                                        @foreach ($product->benefits as $benefit)
                                            <li class="flex gap-3"><x-icon name="check" :size="17" class="mt-1 text-sage-deep" /> <span>{{ $benefit }}</span></li>
                                        @endforeach
                                    </ul>
                                    @break
                                @case('ingredients')
                                    @if ($product->ingredients->isNotEmpty())
                                        <ul class="space-y-4">
                                            @foreach ($product->ingredients as $ingredient)
                                                <li>
                                                    <p class="font-medium text-espresso">{{ $ingredient->name }} <span class="ml-2 text-[0.65rem] font-normal uppercase tracking-[0.2em] text-sage-deep">{{ $ingredient->benefit }}</span></p>
                                                    <p class="mt-1 text-sm">{{ $ingredient->description }}</p>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if (filled($product->ingredients_list))
                                        <p class="mt-5 text-xs uppercase leading-relaxed tracking-wider"><span class="font-medium text-espresso">Full list (INCI):</span> {{ $product->ingredients_list }}</p>
                                    @endif
                                    @break
                                @case('usage')
                                    <div class="whitespace-pre-line">{{ $product->usage_instructions }}</div>
                                    @break
                                @case('delivery')
                                    <ul class="space-y-3">
                                        <li class="flex gap-3"><x-icon name="truck" :size="17" class="mt-1" /> <span>Standard delivery: {{ setting('delivery_standard_eta') }} ({{ money(setting('delivery_standard_fee', 0)) }})@if ((float) setting('free_shipping_threshold', 0) > 0), free over {{ money(setting('free_shipping_threshold')) }}@endif.</span></li>
                                        <li class="flex gap-3"><x-icon name="clock" :size="17" class="mt-1" /> <span>Express delivery: {{ setting('delivery_express_eta') }} ({{ money(setting('delivery_express_fee', 0)) }}).</span></li>
                                        <li class="flex gap-3"><x-icon name="refresh" :size="17" class="mt-1" /> <span>Returns accepted within {{ setting('return_window_days', 14) }} days of delivery. <a class="underline underline-offset-4" href="{{ route('pages.show', 'return-policy') }}">Return policy</a></span></li>
                                    </ul>
                                    @break
                            @endswitch
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================== reviews --}}
    <section id="reviews" class="scroll-mt-24 bg-white py-20 lg:py-28">
        <div class="shell grid gap-14 lg:grid-cols-[0.8fr_1.2fr] lg:gap-24">
            <div>
                <p class="eyebrow">Reviews</p>
                <h2 class="heading mt-4">What customers say</h2>

                <div class="mt-8 flex items-center gap-5">
                    <p class="font-serif text-7xl leading-none">{{ number_format((float) $product->rating_avg, 1) }}</p>
                    <div>
                        <x-stars :rating="$product->rating_avg" />
                        <p class="mt-1 text-sm text-espresso-soft">Based on {{ $totalReviews }} {{ Str::plural('review', $totalReviews) }}</p>
                    </div>
                </div>

                <dl class="mt-7 space-y-2.5">
                    @for ($star = 5; $star >= 1; $star--)
                        @php $count = (int) ($ratingBreakdown[$star] ?? 0); $percent = $totalReviews ? round($count / $totalReviews * 100) : 0; @endphp
                        <div class="flex items-center gap-3 text-sm">
                            <dt class="w-12 text-espresso-soft">{{ $star }} star</dt>
                            <dd class="h-1.5 flex-1 overflow-hidden rounded-full bg-cream"><span class="block h-full rounded-full bg-champagne-deep" style="width: {{ $percent }}%"></span></dd>
                            <dd class="w-8 text-right text-espresso-soft">{{ $count }}</dd>
                        </div>
                    @endfor
                </dl>

                {{-- review form --}}
                <div class="mt-10 rounded-3xl border border-line bg-ivory p-6 sm:p-8">
                    @guest
                        <h3 class="font-serif text-2xl">Share your experience</h3>
                        <p class="mt-2 text-sm text-espresso-soft">Please sign in to write a review.</p>
                        <a href="{{ route('login') }}" class="btn btn-outline btn-sm mt-5">Sign in</a>
                    @else
                        <h3 class="font-serif text-2xl">{{ $ownReview ? 'Update your review' : 'Write a review' }}</h3>
                        @if ($ownReview)
                            <p class="mt-2 flex items-center gap-2 text-sm text-espresso-soft">Current status: <x-badge :color="$ownReview->status->color()">{{ $ownReview->status->label() }}</x-badge></p>
                        @elseif ($hasPurchased)
                            <p class="mt-2 text-sm text-sage-deep">You bought this product — your review will show a “Verified buyer” badge.</p>
                        @endif
                        <form method="POST" action="{{ route('reviews.store', $product) }}" class="mt-5 space-y-5">
                            @csrf
                            <fieldset x-data="{ rating: {{ (int) old('rating', $ownReview?->rating ?? 5) }}, hover: 0 }">
                                <legend class="field-label">Your rating</legend>
                                <div class="flex gap-1" @mouseleave="hover = 0">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <label class="cursor-pointer p-1" @mouseenter="hover = {{ $star }}">
                                            <input type="radio" name="rating" value="{{ $star }}" class="sr-only" x-model.number="rating" @checked((int) old('rating', $ownReview?->rating ?? 5) === $star)>
                                            <svg width="26" height="26" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2" class="text-champagne-deep" :fill="(hover || rating) >= {{ $star }} ? 'currentColor' : 'none'" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                            <span class="sr-only">{{ $star }} {{ Str::plural('star', $star) }}</span>
                                        </label>
                                    @endfor
                                </div>
                                @error('rating') <p class="field-error">{{ $message }}</p> @enderror
                            </fieldset>
                            <x-form.input name="title" label="Title (optional)" :value="$ownReview?->title" maxlength="150" />
                            <x-form.textarea name="body" label="Your review" :value="$ownReview?->body" rows="4" required minlength="10" maxlength="2000" />
                            <button type="submit" class="btn btn-primary btn-sm">{{ $ownReview ? 'Update review' : 'Submit review' }}</button>
                            <p class="text-xs text-espresso-soft">Reviews are published after moderation.</p>
                        </form>
                    @endguest
                </div>
            </div>

            <div>
                @forelse ($reviews as $review)
                    <article class="border-b border-line py-8 first:pt-0">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <x-stars :rating="$review->rating" />
                            <time class="text-xs text-espresso-soft" datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('M j, Y') }}</time>
                        </div>
                        @if ($review->title)
                            <h3 class="mt-4 font-serif text-2xl">{{ $review->title }}</h3>
                        @endif
                        <p class="mt-3 leading-relaxed text-espresso-soft">{{ $review->body }}</p>
                        <p class="mt-4 flex items-center gap-3 text-sm">
                            <span class="font-medium">{{ $review->user?->name ?? 'Customer' }}</span>
                            @if ($review->is_verified_purchase)
                                <span class="flex items-center gap-1.5 text-xs text-sage-deep"><x-icon name="check-circle" :size="14" /> Verified buyer</span>
                            @endif
                        </p>
                    </article>
                @empty
                    <div class="rounded-3xl border border-dashed border-line px-6 py-16 text-center">
                        <p class="font-serif text-3xl">No reviews yet</p>
                        <p class="mt-3 text-sm text-espresso-soft">Be the first to share your experience with {{ $product->name }}.</p>
                    </div>
                @endforelse

                <div class="mt-10">{{ $reviews->fragment('reviews')->links('partials.pagination') }}</div>
            </div>
        </div>
    </section>

    {{-- ============================== related + recently viewed --}}
    @foreach (['You may also like' => $related, 'Recently viewed' => $recentlyViewed] as $heading => $list)
        @if ($list->isNotEmpty())
            <section class="shell py-20 lg:py-28 {{ $loop->first ? '' : 'border-t border-line' }}">
                <h2 class="heading" data-split>{{ $heading }}</h2>
                <div class="mt-12 grid grid-cols-2 gap-x-4 gap-y-12 sm:gap-x-6 lg:grid-cols-4" data-reveal-group>
                    @foreach ($list as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
@endsection
