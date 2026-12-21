@extends('layouts.auth')

@section('title', 'Forgot password')

@section('content')
    <p class="eyebrow">Password help</p>
    <h1 class="mt-4 font-serif text-5xl">Forgot your password?</h1>
    <p class="mt-3 text-sm leading-relaxed text-espresso-soft">Enter the e-mail address of your account and we will send you a link to choose a new password.</p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-10 space-y-5">
        @csrf
        <x-form.input name="email" type="email" label="E-mail" required autofocus autocomplete="username" />
        <button type="submit" class="btn btn-primary btn-block">Send reset link</button>
    </form>
    <a href="{{ route('login') }}" class="link mt-8 self-start">Back to sign in</a>
@endsection
