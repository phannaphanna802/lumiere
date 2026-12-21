@extends('layouts.admin')

@section('title', 'Banners & hero')
@section('subtitle', 'Homepage hero, promotional banner, store story and the announcement bar')

@section('actions')
    <a href="{{ route('admin.banners.create') }}" class="a-btn a-btn-primary"><x-icon name="plus" size="15" /> New banner</a>
@endsection

@php
    $help = [
        'hero' => 'The first active hero is used for the headline next to the 3D product.',
        'promo' => 'The first active promotional banner is shown lower on the homepage.',
        'story' => 'The first active store story is shown on the homepage and the About page.',
        'announcement' => 'All active announcements rotate in the bar at the very top of the store.',
    ];
@endphp

@section('content')
    <div class="space-y-5">
        @foreach ($placements as $key => $label)
            <section class="a-card">
                <div class="a-card-head">
                    <div>
                        <h2 class="a-card-title">{{ $label }}</h2>
                        <p class="text-xs text-ink-soft">{{ $help[$key] ?? '' }}</p>
                    </div>
                    <a href="{{ route('admin.banners.create', ['placement' => $key]) }}" class="a-btn a-btn-sm"><x-icon name="plus" size="14" /> Add</a>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($banners[$key] ?? [] as $banner)
                        <li class="flex flex-wrap items-center gap-4 px-5 py-3">
                            @if ($key !== 'announcement')
                                <img src="{{ $banner->image_url }}" alt="" class="h-14 w-20 shrink-0 rounded-lg border border-line bg-stone-100 object-cover" loading="lazy">
                            @endif
                            <div class="min-w-0 flex-1">
                                @if ($banner->eyebrow)
                                    <p class="text-[0.68rem] font-semibold uppercase tracking-wider text-ink-faint">{{ $banner->eyebrow }}</p>
                                @endif
                                <p class="truncate font-medium">{{ Str::of($banner->title)->replace(['*', "\n"], ['', ' ']) }}</p>
                                <p class="truncate text-xs text-ink-soft">{{ $banner->subtitle }}</p>
                            </div>
                            <span class="text-xs text-ink-faint">Order {{ $banner->sort_order }}</span>
                            <x-badge :color="$banner->is_active ? 'green' : 'slate'">{{ $banner->is_active ? 'Active' : 'Hidden' }}</x-badge>
                            <div class="flex items-center gap-1">
                                <a href="{{ route('admin.banners.edit', $banner) }}" class="a-icon-btn" title="Edit" aria-label="Edit banner"><x-icon name="edit" size="16" /></a>
                                <x-admin.delete :action="route('admin.banners.destroy', $banner)" confirm="Delete this banner?" />
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-xs text-ink-soft">Nothing here — the store shows a neutral default instead.</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
@endsection
