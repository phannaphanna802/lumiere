@extends('layouts.auth')

@section('title', __('Create account'))
@section('quote', __('Join us for early access to new formulas and a faster checkout.'))

@section('content')
    <p class="eyebrow">{{ __('Create account') }}</p>
    <h1 class="mt-4 font-serif text-5xl">{{ __('Join') }} {{ Str::before(setting('store_name', config('app.name')), ' ') }}</h1>
    <p class="mt-3 text-sm text-espresso-soft">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="text-espresso underline underline-offset-4">{{ __('Sign in') }}</a></p>

    <form method="POST" action="{{ route('register') }}" class="mt-10 space-y-5">
        @csrf
        <x-form.input name="name" label="Full name" required autofocus autocomplete="name" maxlength="120" />
        <x-form.input name="email" type="email" label="E-mail" required autocomplete="username" maxlength="190" />
        <x-form.input name="password" type="password" label="Password" required autocomplete="new-password" hint="At least 8 characters, with letters and numbers." />
        <x-form.input name="password_confirmation" type="password" label="Confirm password" required autocomplete="new-password" />
        <div>
            <label class="flex items-start gap-3 text-sm leading-relaxed">
                <input type="checkbox" name="terms" value="1" class="check mt-1" required @checked(old('terms'))>
                <span>{{ __('I agree to the') }} <a href="{{ route('pages.show', 'terms-and-conditions') }}" target="_blank" class="underline underline-offset-4">{{ __('terms & conditions') }}</a> {{ __('and') }} <a href="{{ route('pages.show', 'privacy-policy') }}" target="_blank" class="underline underline-offset-4">{{ __('privacy policy') }}</a>.</span>
            </label>
            @error('terms') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn btn-primary btn-block">{{ __('Create account') }}</button>
    </form>
@endsection
