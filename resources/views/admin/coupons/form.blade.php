@extends('layouts.admin')

@php $editing = $coupon->exists; @endphp

@section('title', $editing ? 'Edit coupon' : 'New coupon')
@section('heading', $editing ? 'Coupon '.$coupon->code : 'New coupon')
@section('back')
    <a href="{{ route('admin.coupons.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Coupons</a>
@endsection

@section('content')
    <form method="POST" action="{{ $editing ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="max-w-3xl"
          x-data="{ type: @js(old('type', $coupon->type?->value ?? 'percent')) }">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">Discount</h2></div>
            <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-admin.field name="code" label="Code" :value="$coupon->code" required maxlength="40" class="font-mono uppercase" placeholder="WELCOME10" hint="Capital letters, numbers, dash and underscore." />
                <x-admin.field name="description" label="Internal description" :value="$coupon->description" maxlength="255" />
                <x-admin.field name="type" label="Type" :options="collect($types)->mapWithKeys(fn ($t) => [$t->value => $t->label()])" :value="$coupon->type" required x-model="type" />
                <div>
                    <label for="f-value" class="a-label">
                        <span x-text="type === 'percent' ? 'Percentage off (%)' : 'Amount off ({{ setting('currency_symbol', '$') }})'">Value</span> <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input id="f-value" type="number" name="value" step="0.01" min="0.01" :max="type === 'percent' ? 100 : null" required value="{{ old('value', $coupon->value) }}" class="a-input">
                    @error('value') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <x-admin.field name="min_order_amount" type="number" step="0.01" min="0" label="Minimum order amount" :value="$coupon->min_order_amount" hint="Cart subtotal required before the code applies. Empty = no minimum." />
                <div x-show="type === 'percent'">
                    <x-admin.field name="max_discount_amount" type="number" step="0.01" min="0.01" label="Maximum discount" :value="$coupon->max_discount_amount" hint="Optional cap for percentage coupons." />
                </div>
            </div>

            <div class="a-card-head border-t"><h2 class="a-card-title">Limits &amp; validity</h2></div>
            <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-admin.field name="usage_limit" type="number" min="1" step="1" label="Total usage limit" :value="$coupon->usage_limit" hint="How many orders may use this code in total. Empty = unlimited." />
                <x-admin.field name="usage_limit_per_user" type="number" min="1" step="1" label="Uses per customer" :value="$coupon->usage_limit_per_user ?? 1" required />
                <x-admin.field name="starts_at" type="datetime-local" label="Starts at" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" hint="Empty = valid immediately." />
                <x-admin.field name="expires_at" type="datetime-local" label="Expires at" :value="$coupon->expires_at?->format('Y-m-d\TH:i')" hint="Empty = never expires." />
                <div class="sm:col-span-2">
                    <x-admin.toggle name="is_active" label="Coupon is active" :checked="$coupon->is_active" hint="Disabled coupons are refused at checkout." />
                </div>
            </div>

            @if ($editing)
                <p class="border-t border-line px-5 py-3 text-xs text-ink-soft">Used {{ $coupon->used_count }} {{ Str::plural('time', $coupon->used_count) }} so far.</p>
            @endif

            <div class="flex flex-wrap gap-2 border-t border-line px-5 py-4">
                <button type="submit" class="a-btn a-btn-primary">{{ $editing ? 'Save changes' : 'Create coupon' }}</button>
                <a href="{{ route('admin.coupons.index') }}" class="a-btn">Cancel</a>
            </div>
        </div>
    </form>
@endsection
