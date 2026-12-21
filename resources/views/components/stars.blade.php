@props(['rating' => 0, 'count' => null])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <span class="stars" style="--rating: {{ number_format((float) $rating, 2, '.', '') }}" role="img" aria-label="Rated {{ number_format((float) $rating, 1) }} out of 5"></span>
    @if ($count !== null)
        <span class="text-xs text-espresso-soft">({{ $count }})</span>
    @endif
</span>
