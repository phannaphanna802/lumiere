@extends('layouts.account')

@section('title', $address->exists ? __('Edit address') : __('New address'))
@section('heading', $address->exists ? __('Edit address') : __('New address'))

@section('account')
    <form method="POST" action="{{ $address->exists ? route('account.addresses.update', $address) : route('account.addresses.store') }}" class="card grid gap-5 sm:grid-cols-2">
        @csrf
        @if ($address->exists) @method('PUT') @endif
        <x-form.input name="label" label="Label" :value="$address->label" required maxlength="40" hint="For example: Home, Office" />
        <x-form.input name="recipient_name" label="Recipient name" :value="$address->recipient_name ?? auth()->user()->name" required maxlength="120" autocomplete="name" />
        <x-form.input name="phone" type="tel" label="Phone number" :value="$address->phone" required maxlength="30" autocomplete="tel" />
        <x-form.input name="country" label="Country" :value="$address->country" required maxlength="100" autocomplete="country-name" />
        <div class="sm:col-span-2"><x-form.input name="line1" label="Address" :value="$address->line1" required maxlength="190" autocomplete="address-line1" /></div>
        <div class="sm:col-span-2"><x-form.input name="line2" label="Apartment, floor, landmark (optional)" :value="$address->line2" maxlength="190" autocomplete="address-line2" /></div>
        <x-form.input name="city" label="City" :value="$address->city" required maxlength="100" autocomplete="address-level2" />
        <x-form.input name="state" label="State / province (optional)" :value="$address->state" maxlength="100" autocomplete="address-level1" />
        <x-form.input name="postal_code" label="Postal code (optional)" :value="$address->postal_code" maxlength="20" autocomplete="postal-code" />
        <label class="flex min-h-11 items-center gap-3 self-end text-sm">
            <input type="hidden" name="is_default" value="0">
            <input type="checkbox" name="is_default" value="1" class="check" @checked(old('is_default', $address->is_default))> {{ __('Use as my default address') }}
        </label>
        <div class="flex gap-3 sm:col-span-2">
            <button type="submit" class="btn btn-primary">{{ __('Save address') }}</button>
            <a href="{{ route('account.addresses.index') }}" class="btn btn-outline">{{ __('Cancel') }}</a>
        </div>
    </form>
@endsection
