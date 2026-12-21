@props(['small' => false])
@php
    // The wordmark is built from the store name configured in Admin > Settings.
    $logo = setting('store_logo');
    $name = (string) setting('store_name', config('app.name'));
    [$first, $rest] = array_pad(explode(' ', $name, 2), 2, null);
@endphp
@if ($logo)
    <img src="{{ media_url($logo) }}" alt="{{ $name }}" {{ $attributes->merge(['class' => $small ? 'h-8 w-auto' : 'h-10 w-auto']) }}>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex flex-col items-center leading-none']) }}>
        <span class="font-serif uppercase {{ $small ? 'text-xl tracking-[0.3em]' : 'text-[1.4rem] tracking-[0.3em] sm:text-[1.85rem] sm:tracking-[0.34em]' }}" style="margin-right:-0.34em">{{ $first }}</span>
        @if ($rest)
            <span class="mt-1 text-[0.5rem] font-medium uppercase tracking-[0.52em] opacity-70" style="margin-right:-0.52em">{{ $rest }}</span>
        @endif
    </span>
@endif
