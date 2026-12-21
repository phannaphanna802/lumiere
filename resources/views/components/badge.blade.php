@props(['color' => 'slate'])
@php
    // Full class names so Tailwind can find them when scanning templates.
    $palette = [
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'blue' => 'bg-sky-50 text-sky-800 ring-sky-600/20',
        'violet' => 'bg-violet-50 text-violet-800 ring-violet-600/20',
        'green' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
        'red' => 'bg-rose-50 text-rose-800 ring-rose-600/20',
        'orange' => 'bg-orange-50 text-orange-800 ring-orange-600/20',
        'slate' => 'bg-stone-100 text-stone-700 ring-stone-500/20',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-1 text-[0.7rem] font-medium ring-1 ring-inset '.($palette[$color] ?? $palette['slate'])]) }}>{{ $slot }}</span>
