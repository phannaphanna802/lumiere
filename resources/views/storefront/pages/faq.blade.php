@extends('layouts.storefront')

@section('title', __('Frequently asked questions'))

@section('content')
    <section class="shell pb-12 pt-12 lg:pt-20">
        <p class="eyebrow" data-reveal>{{ __('Help centre') }}</p>
        <h1 class="display mt-5" data-split>{{ __('Questions,') }} <em class="font-normal italic">{{ __('answered') }}</em></h1>
    </section>

    <section class="shell grid gap-12 pb-24 lg:grid-cols-[16rem_1fr] lg:gap-20 lg:pb-32">
        <nav class="lg:sticky lg:top-28 lg:self-start" aria-label="{{ __('FAQ topics') }}">
            <ul class="flex flex-wrap gap-2 lg:flex-col lg:gap-1">
                @foreach ($faqs->keys() as $category)
                    <li><a href="#faq-{{ Str::slug($category) }}" class="chip hover:border-espresso lg:border-0 lg:bg-transparent lg:px-0 lg:text-base lg:hover:text-espresso">{{ $category }}</a></li>
                @endforeach
            </ul>
            <div class="mt-8 hidden rounded-3xl bg-cream p-6 lg:block">
                <p class="font-serif text-2xl">{{ __('Still need help?') }}</p>
                <p class="mt-2 text-sm text-espresso-soft">{{ __('Our team replies within one business day.') }}</p>
                <a href="{{ route('contact') }}" class="btn btn-primary btn-sm mt-5">{{ __('Contact us') }}</a>
            </div>
        </nav>

        <div class="space-y-16">
            @forelse ($faqs as $category => $questions)
                <section id="faq-{{ Str::slug($category) }}" class="scroll-mt-28">
                    <h2 class="font-serif text-4xl">{{ $category }}</h2>
                    <div class="mt-6 divide-y divide-line border-y border-line">
                        @foreach ($questions as $faq)
                            <details class="group">
                                <summary class="flex min-h-16 list-none items-center justify-between gap-6 py-4 text-lg [&::-webkit-details-marker]:hidden">
                                    <span>{{ $faq->question }}</span>
                                    <x-icon name="plus" :size="18" class="transition-transform duration-500 group-open:rotate-45" />
                                </summary>
                                <div class="max-w-3xl pb-7 leading-relaxed text-espresso-soft whitespace-pre-line">{{ $faq->answer }}</div>
                            </details>
                        @endforeach
                    </div>
                </section>
            @empty
                <p class="lead">{{ __('No questions have been published yet.') }}</p>
            @endforelse
        </div>
    </section>
@endsection
