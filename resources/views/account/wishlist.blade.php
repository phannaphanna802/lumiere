@extends('layouts.account')

@section('title', __('Wishlist'))
@section('heading', __('Wishlist'))

@section('account')
    @if ($products->isEmpty())
        <div class="rounded-3xl border border-dashed border-line px-6 py-16 text-center">
            <span class="mx-auto grid size-16 place-items-center rounded-full bg-cream text-champagne-deep"><x-icon name="heart" :size="24" /></span>
            <p class="mt-5 font-serif text-3xl">{{ __('Nothing saved yet') }}</p>
            <p class="mt-2 text-sm text-espresso-soft">{{ __('Tap the heart on a product to keep it here.') }}</p>
            <a href="{{ route('shop.index') }}" class="btn btn-primary btn-sm mt-6">{{ __('Explore the collection') }}</a>
        </div>
    @else
        <div class="grid grid-cols-2 gap-x-4 gap-y-12 sm:gap-x-6 xl:grid-cols-3">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    @endif
@endsection
