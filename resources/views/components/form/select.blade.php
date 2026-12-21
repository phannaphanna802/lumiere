@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null])
@php $id = $attributes->get('id', 'f-'.$name); @endphp
<div>
    @if ($label)
        <label for="{{ $id }}" class="field-label">{{ __($label) }}@if ($attributes->has('required'))<span class="text-champagne-deep"> *</span>@endif</label>
    @endif
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'field'.($errors->has($name) ? ' !border-red-400' : '')]) }}>
        @if ($placeholder !== null)
            <option value="">{{ __($placeholder) }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($name)
        <p class="field-error">{{ $message }}</p>
    @enderror
</div>
