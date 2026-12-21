@props(['class' => ''])
@php
    $nextLocale = app()->getLocale() === 'km' ? 'en' : 'km';
    $targetLabel = $nextLocale === 'km' ? __('Switch to Khmer') : __('Switch to English');
@endphp
<form method="POST" action="{{ route('locale.update') }}" class="inline-flex {{ $class }}" aria-label="{{ __('Language') }}">
    @csrf
    <input type="hidden" name="locale" value="{{ $nextLocale }}">
    <button type="submit" class="inline-flex min-h-10 p-3 items-center justify-center rounded-full border border-line px-3 text-xs font-semibold tracking-wide transition hover:bg-cream" aria-label="{{ $targetLabel }}" title="{{ $targetLabel }}">
        {{ $nextLocale === 'km' ? 'ខ្មែរ' : 'English' }}
    </button>
</form>
