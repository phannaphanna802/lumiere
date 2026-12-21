{{-- Shared by the "add" form and every inline "edit" form of admin/attributes/index.
     $useOld: only the form that failed validation shows old input + errors. --}}
@php
    $val = fn (string $field) => $useOld ? old($field, $item?->{$field}) : $item?->{$field};
    $err = fn (string $field) => $useOld ? $errors->first($field) : null;
@endphp
<div class="{{ $item ? '' : '' }}">
    <label for="{{ $prefix }}-name" class="a-label">Name <span class="text-rose-600" aria-hidden="true">*</span></label>
    <input id="{{ $prefix }}-name" type="text" name="name" value="{{ $val('name') }}" required maxlength="80" class="a-input">
    @if ($err('name')) <p class="a-error">{{ $err('name') }}</p> @endif
</div>
@if (in_array('benefit', $fields, true))
    <div>
        <label for="{{ $prefix }}-benefit" class="a-label">Key benefit</label>
        <input id="{{ $prefix }}-benefit" type="text" name="benefit" value="{{ $val('benefit') }}" maxlength="255" class="a-input" placeholder="Brightens and evens skin tone">
        @if ($err('benefit')) <p class="a-error">{{ $err('benefit') }}</p> @endif
    </div>
@endif
@if (in_array('tagline', $fields, true))
    <div>
        <label for="{{ $prefix }}-tagline" class="a-label">Tagline</label>
        <input id="{{ $prefix }}-tagline" type="text" name="tagline" value="{{ $val('tagline') }}" maxlength="255" class="a-input">
        @if ($err('tagline')) <p class="a-error">{{ $err('tagline') }}</p> @endif
    </div>
@endif
<div class="{{ $item ? 'sm:col-span-2' : '' }}">
    <label for="{{ $prefix }}-description" class="a-label">Description</label>
    <textarea id="{{ $prefix }}-description" name="description" rows="2" maxlength="2000" class="a-input">{{ $val('description') }}</textarea>
    @if ($err('description')) <p class="a-error">{{ $err('description') }}</p> @endif
</div>
@if (in_array('image', $fields, true))
    <div>
        <label for="{{ $prefix }}-image" class="a-label">Image</label>
        <input id="{{ $prefix }}-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="a-input">
        @if ($err('image')) <p class="a-error">{{ $err('image') }}</p> @endif
    </div>
@endif
@if (in_array('is_featured', $fields, true))
    <label class="flex items-center gap-2.5 self-end pb-2 text-[0.84rem]">
        <input type="hidden" name="is_featured" value="0">
        <input type="checkbox" name="is_featured" value="1" class="a-check" @checked($val('is_featured'))>
        Feature on the homepage
    </label>
@endif
