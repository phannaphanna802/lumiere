@props(['config', 'label' => 'Chart'])
{{-- The chart definition is printed as an (HTML-escaped) JSON attribute and read by resources/js/admin.js. --}}
<div {{ $attributes->merge(['class' => 'relative h-72']) }}>
    <canvas role="img" aria-label="{{ $label }}" data-chart="{{ json_encode($config) }}"></canvas>
</div>
