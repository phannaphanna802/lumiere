@extends('layouts.admin')

@section('title', 'Reviews')
@section('subtitle', $pendingCount ? $pendingCount.' '.Str::plural('review', $pendingCount).' waiting for moderation' : 'Every review has been moderated')

@section('content')
    <nav class="mb-4 flex flex-wrap gap-1" aria-label="Review status">
        <a href="{{ route('admin.reviews.index') }}" class="a-tab" @if (empty($filters['status'])) aria-current="page" @endif>All</a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.reviews.index', ['status' => $status->value]) }}" class="a-tab" @if (($filters['status'] ?? null) === $status->value) aria-current="page" @endif>
                {{ $status->label() }}
                @if ($status->value === 'pending' && $pendingCount)
                    <span class="rounded-full bg-amber-500 px-1.5 text-[0.65rem] font-semibold text-white">{{ $pendingCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="space-y-3">
        @forelse ($reviews as $review)
            <article class="a-card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-stars :rating="$review->rating" />
                            <x-badge :color="$review->status->color()">{{ $review->status->label() }}</x-badge>
                            @if ($review->is_verified_purchase)
                                <x-badge color="green"><x-icon name="check" size="11" /> Verified purchase</x-badge>
                            @endif
                            @if ($review->is_featured)
                                <x-badge color="violet">On homepage</x-badge>
                            @endif
                        </div>
                        <h2 class="mt-3 font-semibold">{{ $review->title ?: 'Untitled review' }}</h2>
                        {{-- Customer text: always escaped by Blade. --}}
                        <p class="mt-1 max-w-3xl whitespace-pre-line text-[0.84rem] text-ink-soft">{{ $review->body }}</p>
                        <p class="mt-3 text-xs text-ink-faint">
                            {{ $review->user?->name ?? 'Deleted customer' }}
                            · on
                            @if ($review->product)
                                <a href="{{ route('products.show', $review->product) }}" target="_blank" rel="noopener" class="a-link">{{ $review->product->name }}</a>
                            @else
                                a deleted product
                            @endif
                            · {{ $review->created_at->format('M j, Y') }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($review->status->value !== 'approved')
                            <form method="POST" action="{{ route('admin.reviews.update', $review) }}">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="approved">
                                <button type="submit" class="a-btn a-btn-sm a-btn-primary"><x-icon name="check" size="14" /> Approve</button>
                            </form>
                        @endif
                        @if ($review->status->value !== 'hidden')
                            <form method="POST" action="{{ route('admin.reviews.update', $review) }}">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="hidden">
                                <button type="submit" class="a-btn a-btn-sm">Hide</button>
                            </form>
                        @endif
                        @if ($review->status->value === 'approved')
                            <form method="POST" action="{{ route('admin.reviews.feature', $review) }}">@csrf @method('PATCH')
                                <button type="submit" class="a-btn a-btn-sm"><x-icon name="star" size="14" /> {{ $review->is_featured ? 'Remove from homepage' : 'Feature on homepage' }}</button>
                            </form>
                        @endif
                        <x-admin.delete :action="route('admin.reviews.destroy', $review)" confirm="Delete this review permanently?" />
                    </div>
                </div>
            </article>
        @empty
            <div class="a-card"><x-admin.empty icon="star" title="No reviews here">Customer reviews show up here for moderation before they are published.</x-admin.empty></div>
        @endforelse
    </div>

    @if ($reviews->hasPages())
        <div class="a-card mt-4">{{ $reviews->links('admin.partials.pagination') }}</div>
    @endif
@endsection
