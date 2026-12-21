@extends('layouts.account')

@section('title', __('My reviews'))
@section('heading', __('My reviews'))

@section('account')
    <div class="space-y-4">
        @forelse ($reviews as $review)
            <article class="card flex gap-5">
                @if ($review->product)
                    <img src="{{ $review->product->image_url }}" alt="" class="size-20 shrink-0 rounded-2xl object-cover" width="80" height="80" loading="lazy">
                @endif
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="font-serif text-2xl leading-tight">{{ $review->product?->name ?? __('Product no longer available') }}</p>
                        <x-badge :color="$review->status->color()">{{ __($review->status->label()) }}</x-badge>
                    </div>
                    <x-stars class="mt-2" :rating="$review->rating" />
                    @if ($review->title) <p class="mt-3 font-medium">{{ $review->title }}</p> @endif
                    <p class="mt-1 text-sm leading-relaxed text-espresso-soft">{{ $review->body }}</p>
                    <div class="mt-4 flex items-center gap-5 text-sm">
                        <span class="text-xs text-espresso-soft">{{ $review->created_at->format('M j, Y') }}</span>
                        @if ($review->product && $review->product->status->value === 'active')
                            <a href="{{ route('products.show', $review->product) }}#reviews" class="underline underline-offset-4">{{ __('Edit') }}</a>
                        @endif
                        <form method="POST" action="{{ route('account.reviews.destroy', $review) }}" onsubmit="return confirm(@js(__('Delete this review?')))">
                            @csrf @method('DELETE')
                            <button type="submit" class="min-h-9 text-espresso-soft underline underline-offset-4 hover:text-red-700">{{ __('Delete') }}</button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-3xl border border-dashed border-line px-6 py-16 text-center">
                <p class="font-serif text-3xl">{{ __('You have not written a review yet') }}</p>
                <p class="mt-2 text-sm text-espresso-soft">{{ __('Share your experience on any product page.') }}</p>
            </div>
        @endforelse
    </div>
    <div class="mt-10">{{ $reviews->links('partials.pagination') }}</div>
@endsection
