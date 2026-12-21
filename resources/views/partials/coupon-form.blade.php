@if ($summary->coupon)
    <div class="flex items-center justify-between gap-3 rounded-2xl border border-sage/60 bg-sage/15 px-4 py-3">
        <p class="flex items-center gap-2.5 text-sm"><x-icon name="tag" :size="16" class="text-sage-deep" /> <span><strong class="font-medium">{{ $summary->coupon->code }}</strong> {{ __('applied') }} · {{ $summary->coupon->value_label }}</span></p>
        <form method="POST" action="{{ route('cart.coupon.remove') }}">
            @csrf @method('DELETE')
            <button type="submit" class="min-h-9 text-xs underline underline-offset-4">{{ __('Remove') }}</button>
        </form>
    </div>
@else
    <form method="POST" action="{{ route('cart.coupon.apply') }}">
        @csrf
        <label for="coupon-code" class="field-label">{{ __('Coupon code') }}</label>
        <div class="flex gap-2">
            <input id="coupon-code" type="text" name="code" value="{{ old('code') }}" maxlength="40" placeholder="{{ __('Enter code') }}" autocomplete="off" class="field !rounded-full uppercase placeholder:normal-case" required>
            <button type="submit" class="btn btn-outline btn-sm shrink-0">{{ __('Apply') }}</button>
        </div>
        @error('code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
    </form>
@endif
@if ($summary->couponError)
    <p class="field-error" role="alert">{{ $summary->couponError }}</p>
@endif
