@props(['icon' => 'box', 'title' => 'Nothing here yet'])
<div class="a-empty">
    <span class="mx-auto grid size-12 place-items-center rounded-full bg-stone-100 text-ink-faint"><x-icon :name="$icon" size="20" /></span>
    <p class="mt-4 font-medium text-ink">{{ $title }}</p>
    @if (trim($slot))
        <div class="mx-auto mt-1 max-w-sm text-[0.82rem]">{{ $slot }}</div>
    @endif
</div>
