@extends('layouts.storefront')

@section('title', $page->title)

@section('content')
    <article class="shell max-w-3xl pb-24 pt-12 lg:pb-32 lg:pt-20">
        <p class="eyebrow" data-reveal>{{ __('Last updated') }} {{ $page->updated_at->format('F j, Y') }}</p>
        <h1 class="display mt-5" data-split>{{ $page->title }}</h1>
        {{-- $page->html is Markdown rendered with raw HTML stripped and unsafe links removed. --}}
        <div class="prose-luxe mt-12" data-reveal>{{ $page->html }}</div>
    </article>
@endsection
