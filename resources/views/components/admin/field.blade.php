@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'options' => null,      // array value => label: renders a <select>
    'placeholder' => null,  // first empty <option> of a select
    'rows' => 4,
    'bag' => 'default',
])
@php
    // "variants[0][name]" => "variants.0.name" for old() and the error bag.
    $key = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id = $attributes->get('id', 'f-'.str_replace('.', '-', $key));
    $error = $errors->getBag($bag)->first($key);
    $current = in_array($type, ['password', 'file'], true) ? null : old($key, $value);
    if ($current instanceof \BackedEnum) {
        $current = $current->value;
    }
    $describedBy = trim(($error ? $id.'-error ' : '').($hint ? $id.'-hint' : ''));
    $control = $attributes->except('id')->merge([
        'id' => $id,
        'name' => $name,
        'class' => 'a-input'.($error ? ' !border-rose-400' : ''),
        'aria-invalid' => $error ? 'true' : null,
        'aria-describedby' => $describedBy ?: null,
    ]);
@endphp
<div>
    @if ($label)
        <label for="{{ $id }}" class="a-label">{{ $label }}@if ($attributes->has('required')) <span class="text-rose-600" aria-hidden="true">*</span>@endif</label>
    @endif

    @if ($options !== null)
        <select {{ $control }}>
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea {{ $control->merge(['rows' => $rows, 'placeholder' => $placeholder]) }}>{{ $current }}</textarea>
    @else
        <input {{ $control->merge(['type' => $type, 'placeholder' => $placeholder, 'value' => $current]) }}>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="a-error">{{ $error }}</p>
    @endif
    @if ($hint)
        <p id="{{ $id }}-hint" class="a-hint">{{ $hint }}</p>
    @endif
</div>
