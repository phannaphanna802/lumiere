@extends('layouts.admin')

@php $editing = $banner->exists; @endphp

@section('title', $editing ? 'Edit banner' : 'New banner')
@section('back')
    <a href="{{ route('admin.banners.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Banners &amp; hero</a>
@endsection

@section('content')
    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" class="max-w-3xl"
          x-data="{ placement: @js(old('placement', $banner->placement)) }">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="a-card">
            <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-admin.field name="placement" label="Placement" :options="$placements" :value="$banner->placement" required x-model="placement" />
                <div x-show="placement !== 'announcement'">
                    <x-admin.field name="eyebrow" label="Small label above the title" :value="$banner->eyebrow" maxlength="120" placeholder="The new ritual of radiance" />
                </div>
                <div class="sm:col-span-2">
                    <x-admin.field name="title" type="textarea" rows="2" label="Title" :value="$banner->title" required maxlength="190"
                                   hint="Wrap words in *asterisks* to set them in italics. A new line starts a new headline line." />
                </div>
                <div class="sm:col-span-2" x-show="placement !== 'announcement'">
                    <x-admin.field name="subtitle" type="textarea" rows="4" label="Text" :value="$banner->subtitle" maxlength="2000" hint="An empty line starts a new paragraph (brand story)." />
                </div>
                <x-admin.field name="cta_label" label="Button label" :value="$banner->cta_label" maxlength="60" placeholder="Shop the collection" x-bind:disabled="placement === 'announcement'" />
                <x-admin.field name="cta_url" label="Link" :value="$banner->cta_url" maxlength="255" placeholder="/shop" hint="Start with “/” for a page of this store, or with https:// for another site." />
                <div x-show="!['announcement', 'hero'].includes(placement)" x-data="imagePreview(@js($banner->image ? [$banner->image_url] : []))">
                    <x-admin.field name="image" type="file" label="Image" accept="image/jpeg,image/png,image/webp" @change="pick($event)"
                                   hint="JPG, PNG or WebP, max {{ number_format(config('shop.uploads.image_max_kb') / 1024, 0) }} MB." />
                    <template x-for="url in previews" :key="url">
                        <img :src="url" alt="Banner image preview" class="mt-3 aspect-[4/3] w-48 rounded-lg border border-line object-cover">
                    </template>
                </div>
                <div class="space-y-4">
                    <x-admin.field name="sort_order" type="number" min="0" max="9999" label="Sort order" :value="$banner->sort_order ?? 0" hint="Lower numbers come first." />
                    <x-admin.toggle name="is_active" label="Show in the store" :checked="$banner->is_active" />
                </div>
            </div>
            <p class="border-t border-line px-5 py-3 text-xs text-ink-soft" x-show="placement === 'hero'" x-cloak>The hero uses the interactive 3D product instead of an image.</p>
            <div class="flex flex-wrap gap-2 border-t border-line px-5 py-4">
                <button type="submit" class="a-btn a-btn-primary">{{ $editing ? 'Save changes' : 'Create banner' }}</button>
                <a href="{{ route('admin.banners.index') }}" class="a-btn">Cancel</a>
            </div>
        </div>
    </form>
@endsection
