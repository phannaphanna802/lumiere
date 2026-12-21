@props(['name', 'label', 'checked' => false, 'hint' => null])
@php
    $key = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    // After a failed submit use what the user sent, otherwise the stored value.
    $isOn = session()->hasOldInput() ? (bool) old($key) : (bool) $checked;
    $id = 'f-'.str_replace('.', '-', $key);
@endphp
<div class="flex items-start gap-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" role="switch" id="{{ $id }}" name="{{ $name }}" value="1" @checked($isOn) {{ $attributes->merge(['class' => 'a-toggle mt-0.5']) }}>
    <label for="{{ $id }}" class="cursor-pointer leading-tight">
        <span class="block text-[0.84rem] font-medium">{{ $label }}</span>
        @if ($hint)
            <span class="mt-0.5 block text-xs text-ink-faint">{{ $hint }}</span>
        @endif
    </label>
</div>
