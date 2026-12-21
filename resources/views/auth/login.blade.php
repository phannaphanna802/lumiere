@extends('layouts.auth')

@section('title', __('Sign in'))

@section('content')
    <p class="eyebrow">{{ __('Welcome back') }}</p>
    <h1 class="mt-4 font-serif text-5xl">{{ __('Sign in') }}</h1>
    <p class="mt-3 text-sm text-espresso-soft">{{ __('New to') }} {{ Str::before(setting('store_name', config('app.name')), ' ') }}? <a href="{{ route('register') }}" class="text-espresso underline underline-offset-4">{{ __('Create an account') }}</a></p>

    <form method="POST" action="{{ route('login') }}" class="mt-10 space-y-5">
        @csrf
        <x-form.input name="email" type="email" label="E-mail" required autofocus autocomplete="username" />
        <div>
            <div class="flex items-center justify-between">
                <label for="f-password" class="field-label">{{ __('Password') }}</label>
                <a href="{{ route('password.request') }}" class="mb-2 text-xs text-espresso-soft underline underline-offset-4 hover:text-espresso">{{ __('Forgot password?') }}</a>
            </div>
            <input id="f-password" type="password" name="password" required autocomplete="current-password" class="field">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <label class="flex min-h-11 items-center gap-3 text-sm">
            <input type="checkbox" name="remember" value="1" class="check"> {{ __('Keep me signed in') }}
        </label>
        <button type="submit" class="btn btn-primary btn-block">{{ __('Sign in') }}</button>
    </form>
@endsection
