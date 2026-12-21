@extends('layouts.account')

@section('title', __('Profile'))
@section('heading', __('Profile & password'))

@section('account')
    <form method="POST" action="{{ route('account.profile.update') }}" class="card grid gap-5 sm:grid-cols-2">
        @csrf @method('PUT')
        <h2 class="font-serif text-3xl sm:col-span-2">{{ __('Personal details') }}</h2>
        <x-form.input name="name" label="Full name" :value="$user->name" required maxlength="120" autocomplete="name" />
        <x-form.input name="email" type="email" label="E-mail" :value="$user->email" required maxlength="190" autocomplete="email" hint="Changing your e-mail requires a new verification." />
        <x-form.input name="phone" type="tel" label="Phone number" :value="$profile->phone" maxlength="30" autocomplete="tel" />
        <x-form.input name="date_of_birth" type="date" label="Date of birth" :value="$profile->date_of_birth?->format('Y-m-d')" max="{{ now()->subDay()->format('Y-m-d') }}" />
        <x-form.select name="gender" label="Gender" :value="$profile->gender" placeholder="Prefer not to say"
            :options="['female' => __('Female'), 'male' => __('Male'), 'other' => __('Other')]" />
        <x-form.select name="skin_type_id" label="My skin type" :value="$profile->skin_type_id" placeholder="Not sure yet"
            :options="$skinTypes->pluck('name', 'id')->all()" />
        <label class="flex min-h-11 items-center gap-3 text-sm sm:col-span-2">
            <input type="hidden" name="marketing_opt_in" value="0">
            <input type="checkbox" name="marketing_opt_in" value="1" class="check" @checked(old('marketing_opt_in', $profile->marketing_opt_in))> {{ __('Send me news about launches and offers') }}
        </label>
        <div class="sm:col-span-2"><button type="submit" class="btn btn-primary">{{ __('Save changes') }}</button></div>
    </form>

    <form method="POST" action="{{ route('account.password.update') }}" class="card mt-6 grid gap-5 sm:grid-cols-2" id="password">
        @csrf @method('PUT')
        <h2 class="font-serif text-3xl sm:col-span-2">{{ __('Change password') }}</h2>
        <div class="sm:col-span-2"><x-form.input name="current_password" type="password" label="Current password" bag="password" required autocomplete="current-password" /></div>
        <x-form.input name="password" type="password" label="New password" bag="password" required autocomplete="new-password" hint="At least 8 characters, with letters and numbers." />
        <x-form.input name="password_confirmation" type="password" label="Confirm new password" bag="password" required autocomplete="new-password" />
        <div class="sm:col-span-2"><button type="submit" class="btn btn-primary">{{ __('Update password') }}</button></div>
    </form>
@endsection
