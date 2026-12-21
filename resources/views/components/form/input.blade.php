@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'bag' => 'default', 'hint' => null])
@php
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name));
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
@endphp
<div>
    @if ($label)
        <label for="{{ $id }}" class="field-label">{{ __($label) }}@if ($attributes->has('required'))<span class="text-champagne-deep"> *</span>@endif</label>
    @endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
        @unless ($type === 'password' || $type === 'file') value="{{ old($errorKey, $value) }}" @endunless
        {{ $attributes->merge(['class' => 'field'.($errors->getBag($bag)->has($errorKey) ? ' !border-red-400' : '')]) }}
        @if ($errors->getBag($bag)->has($errorKey)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @if ($hint)
        <p class="mt-1.5 text-xs text-espresso-soft/80">{{ __($hint) }}</p>
    @endif
    @if ($errors->getBag($bag)->has($errorKey))
        <p id="{{ $id }}-error" class="field-error">{{ $errors->getBag($bag)->first($errorKey) }}</p>
    @endif
</div>
