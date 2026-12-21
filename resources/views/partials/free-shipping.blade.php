@if ($summary->freeShippingThresholdCents > 0 && ! $summary->isEmpty())
    @php
        $missing = $summary->amountToFreeShippingCents();
        $progress = min(100, round(($summary->freeShippingThresholdCents - $missing) / $summary->freeShippingThresholdCents * 100));
    @endphp
    <div class="{{ $class ?? '' }}">
        <p class="text-sm">
            @if ($missing > 0)
                {{ __('You are :amount away from free standard delivery.', ['amount' => money($missing / 100)]) }}
            @else
                <span class="flex items-center gap-2 text-sage-deep"><x-icon name="check-circle" :size="16" /> {{ __('You have unlocked free standard delivery.') }}</span>
            @endif
        </p>
        <div class="mt-3 h-1 overflow-hidden rounded-full bg-cream" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Progress to free delivery') }}">
            <span class="block h-full rounded-full bg-champagne-deep transition-all duration-700" style="width: {{ $progress }}%"></span>
        </div>
    </div>
@endif
