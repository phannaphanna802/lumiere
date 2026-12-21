@extends('layouts.storefront')

@section('title', __('Our story'))

@section('content')
    <section class="shell pb-16 pt-12 text-center lg:pb-24 lg:pt-20">
        <p class="eyebrow" data-reveal">{{ $story?->eyebrow ?? __('Our story') }}</p>
        <h1 class="display mx-auto mt-6 max-w-5xl" data-split>{{ emphasis($story?->title ?? __('Skincare, *considered*')) }}</h1>
        <p class="lead mx-auto mt-8 max-w-2xl whitespace-pre-line" data-reveal>{{ $story?->subtitle }}</p>
    </section>

    @if ($story?->image)
        <section class="shell">
            <div class="aspect-[4/5] overflow-hidden rounded-[2.5rem] sm:aspect-[16/9]" data-reveal="clip">
                <img src="{{ $story->image_url }}" alt="" class="h-[120%] w-full object-cover" data-parallax="8" width="1600" height="900">
            </div>
        </section>
    @endif

    <section class="shell grid gap-14 py-24 lg:grid-cols-3 lg:gap-16 lg:py-36">
        @foreach ([
            ['01', 'Fewer, better ingredients', 'Each formula is built around a small number of proven actives at meaningful concentrations. Nothing is added for marketing.'],
            ['02', 'Gentle by design', 'We test every product on sensitive skin and formulate without parabens, sulphates or synthetic fragrance.'],
            ['03', 'A ritual, not a routine', 'Textures, scents and packaging are designed to turn two minutes at the mirror into the calmest part of your day.'],
        ] as [$number, $title, $text])
            <article class="border-t border-espresso/15 pt-8" data-reveal data-delay="{{ $loop->index * 0.1 }}">
                <p class="font-serif text-3xl text-champagne-deep">{{ $number }}</p>
                <h2 class="mt-5 font-serif text-4xl">{{ __($title) }}</h2>
                <p class="mt-4 leading-relaxed text-espresso-soft">{{ __($text) }}</p>
            </article>
        @endforeach
    </section>

    @if ($ingredients->isNotEmpty())
        <section class="bg-cream py-24 lg:py-32">
            <div class="shell">
                <p class="eyebrow" data-reveal>{{ __('What goes inside') }}</p>
                <h2 class="heading mt-5 max-w-2xl" data-split>{{ __('The actives we') }} <em class="font-normal italic">{{ __('believe in') }}</em></h2>
                <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4" data-reveal-group>
                    @foreach ($ingredients as $ingredient)
                        <article class="rounded-[2rem] bg-ivory p-8">
                            <span class="grid size-12 place-items-center rounded-full bg-white text-champagne-deep"><x-icon name="droplet" /></span>
                            <h3 class="mt-6 font-serif text-3xl">{{ $ingredient->name }}</h3>
                            <p class="mt-2 text-[0.66rem] uppercase tracking-[0.22em] text-sage-deep">{{ $ingredient->benefit }}</p>
                            <p class="mt-4 text-sm leading-relaxed text-espresso-soft">{{ $ingredient->description }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="shell py-24 text-center lg:py-32">
        <h2 class="heading mx-auto max-w-3xl" data-split>{{ __('Find the formula made for') }} <em class="font-normal italic">{{ __('your skin') }}</em></h2>
        <div class="mt-10 flex flex-wrap justify-center gap-3" data-reveal>
            <a href="{{ route('shop.index') }}" class="btn btn-primary">{{ __('Shop the collection') }}</a>
            <a href="{{ route('contact') }}" class="btn btn-outline">{{ __('Talk to us') }}</a>
        </div>
    </section>
@endsection
