@extends('layouts.storefront')

@section('title', __('Contact'))

@section('content')
    <section class="shell grid gap-14 pb-24 pt-12 lg:grid-cols-[0.9fr_1.1fr] lg:gap-24 lg:pb-32 lg:pt-20">
        <div>
            <p class="eyebrow" data-reveal>{{ __('Contact') }}</p>
            <h1 class="display mt-5" data-split>{{ __('We would love to') }} <em class="font-normal italic">{{ __('hear from you') }}</em></h1>
            <p class="lead mt-7 max-w-md" data-reveal>{{ __('Questions about a formula, your order or your skin? Write to us — a real person will answer.') }}</p>

            <ul class="mt-12 space-y-7" data-reveal-group>
                @foreach ([
                    ['pin', 'Visit', setting('contact_address'), null],
                    ['phone', 'Call', setting('contact_phone'), setting('contact_phone') ? 'tel:'.preg_replace('/[^0-9+]/', '', setting('contact_phone')) : null],
                    ['mail', 'Write', setting('contact_email'), setting('contact_email') ? 'mailto:'.setting('contact_email') : null],
                    ['clock', 'Opening hours', setting('contact_hours'), null],
                ] as [$icon, $label, $value, $href])
                    @if (filled($value))
                        <li class="flex gap-5">
                            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-cream text-champagne-deep"><x-icon :name="$icon" :size="18" /></span>
                            <div>
                                <p class="text-[0.66rem] uppercase tracking-[0.22em] text-espresso-soft">{{ __($label) }}</p>
                                @if ($href)
                                    <a href="{{ $href }}" class="mt-1 block font-serif text-2xl hover:text-champagne-deep">{{ $value }}</a>
                                @else
                                    <p class="mt-1 font-serif text-2xl">{{ $value }}</p>
                                @endif
                            </div>
                        </li>
                    @endif
                @endforeach
            </ul>
        </div>

        <div class="card !p-7 sm:!p-10" data-reveal="right">
            @if (session('success'))
                <div class="flex items-start gap-3 rounded-2xl bg-sage/20 px-5 py-4 text-sm" role="status"><x-icon name="check-circle" :size="18" class="mt-0.5 text-sage-deep" /> {{ __(session('success')) }}</div>
            @endif
            <h2 class="font-serif text-3xl {{ session('success') ? 'mt-8' : '' }}">{{ __('Send a message') }}</h2>
            <form method="POST" action="{{ route('contact.send') }}" class="mt-7 grid gap-5 sm:grid-cols-2">
                @csrf
                {{-- Honeypot: hidden from people, tempting for bots. --}}
                <div class="hidden" aria-hidden="true">
                    <label for="website">{{ __('Website') }}</label>
                    <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
                </div>
                <x-form.input name="name" label="Your name" :value="auth()->user()?->name" required maxlength="120" autocomplete="name" />
                <x-form.input name="email" type="email" label="E-mail" :value="auth()->user()?->email" required maxlength="190" autocomplete="email" />
                <x-form.input name="phone" type="tel" label="Phone (optional)" maxlength="30" autocomplete="tel" />
                <x-form.input name="subject" label="Subject" required maxlength="190" />
                <div class="sm:col-span-2"><x-form.textarea name="message" label="Message" rows="6" required minlength="10" maxlength="3000" /></div>
                <div class="sm:col-span-2"><button type="submit" class="btn btn-primary">{{ __('Send message') }}</button></div>
            </form>
        </div>
    </section>
@endsection
