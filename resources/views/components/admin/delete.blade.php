@props(['action', 'confirm' => 'Delete this item? This cannot be undone.', 'label' => 'Delete', 'icon' => true, 'method' => 'DELETE'])
<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" class="inline">
    @csrf
    @method($method)
    @if ($icon)
        <button type="submit" class="a-icon-btn hover:!bg-rose-50 hover:!text-rose-700" title="{{ $label }}" aria-label="{{ $label }}"><x-icon name="trash" size="16" /></button>
    @else
        <button type="submit" {{ $attributes->merge(['class' => 'a-btn a-btn-danger']) }}>{{ $label }}</button>
    @endif
</form>
