@props(['label', 'value', 'icon' => 'chart', 'hint' => null, 'change' => null, 'href' => null, 'tone' => 'neutral'])
@php
    $tones = [
        'neutral' => 'bg-accent-soft text-accent',
        'green' => 'bg-emerald-50 text-emerald-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'red' => 'bg-rose-50 text-rose-700',
        'blue' => 'bg-sky-50 text-sky-700',
    ];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'a-card flex items-start gap-4 p-5'.($href ? ' transition hover:border-accent/50' : '')]) }}>
    <span class="grid size-10 shrink-0 place-items-center rounded-lg {{ $tones[$tone] ?? $tones['neutral'] }}"><x-icon :name="$icon" size="19" /></span>
    <span class="min-w-0">
        <span class="block text-xs font-medium text-ink-soft">{{ $label }}</span>
        <span class="mt-1 block truncate text-[1.45rem] font-semibold leading-none tracking-tight">{{ $value }}</span>
        @if ($change !== null)
            <span class="mt-2 inline-flex items-center gap-1 text-xs font-medium {{ $change >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                {{ $change >= 0 ? '▲' : '▼' }} {{ number_format(abs($change), 1) }}% <span class="font-normal text-ink-faint">vs previous period</span>
            </span>
        @elseif ($hint)
            <span class="mt-2 block text-xs text-ink-faint">{{ $hint }}</span>
        @endif
    </span>
</{{ $tag }}>
