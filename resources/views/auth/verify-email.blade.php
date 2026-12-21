@extends('layouts.auth')

@section('title', 'Verify your e-mail')

@section('content')
    <span class="grid size-16 place-items-center rounded-full bg-cream text-champagne-deep"><x-icon name="mail" :size="24" /></span>
    <h1 class="mt-7 font-serif text-5xl">Check your inbox</h1>
    <p class="mt-4 leading-relaxed text-espresso-soft">We sent a verification link to <strong class="font-medium text-espresso">{{ auth()->user()->email }}</strong>. Click the link to activate your account.</p>

    <form method="POST" action="{{ route('verification.send') }}" class="mt-9">
        @csrf
        <button type="submit" class="btn btn-primary btn-block">Resend verification e-mail</button>
    </form>
    <div class="mt-6 flex items-center justify-between text-sm">
        <a href="{{ route('home') }}" class="underline underline-offset-4">Continue browsing</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="min-h-11 text-espresso-soft underline underline-offset-4">Sign out</button>
        </form>
    </div>
@endsection
