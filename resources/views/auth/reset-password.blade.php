@extends('layouts.auth')

@section('title', __('Choose a new password'))

@section('content')
    <p class="eyebrow">{{ __('Password help') }}</p>
    <h1 class="mt-4 font-serif text-5xl">{{ __('Choose a new password') }}</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-10 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form.input name="email" type="email" label="E-mail" :value="$email" required autocomplete="username" />
        <x-form.input name="password" type="password" label="New password" required autofocus autocomplete="new-password" hint="At least 8 characters, with letters and numbers." />
        <x-form.input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
        <button type="submit" class="btn btn-primary btn-block">{{ __('Reset password') }}</button>
    </form>
@endsection
