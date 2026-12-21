@props(['name', 'label' => null, 'value' => null, 'rows' => 4, 'hint' => null])
@php $id = $attributes->get('id', 'f-'.$name); @endphp
<div>
    @if ($label)
        <label for="{{ $id }}" class="field-label">{{ __($label) }}@if ($attributes->has('required'))<span class="text-champagne-deep"> *</span>@endif</label>
    @endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->merge(['class' => 'field'.($errors->has($name) ? ' !border-red-400' : '')]) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)
        <p class="mt-1.5 text-xs text-espresso-soft/80">{{ __($hint) }}</p>
    @endif
    @error($name)
        <p class="field-error">{{ $message }}</p>
    @enderror
</div>
