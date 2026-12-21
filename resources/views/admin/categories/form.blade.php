@extends('layouts.admin')

@php $editing = $category->exists; @endphp

@section('title', $editing ? 'Edit category' : 'New category')
@section('heading', $editing ? $category->name : 'New category')
@section('back')
    <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Categories</a>
@endsection

@section('content')
    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="max-w-3xl">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="a-card" x-data="slugger(@js(old('name', $category->name ?? '')), @js(old('slug', $category->slug ?? '')), @js($editing))">
            <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-admin.field name="name" label="Name" :value="$category->name" required maxlength="120" x-model="name" @input="sync()" />
                <x-admin.field name="slug" label="URL slug" :value="$category->slug" maxlength="140" x-model="slug" @input="locked = true" hint="Leave empty to generate it from the name." />
                <div class="sm:col-span-2">
                    <x-admin.field name="description" type="textarea" rows="3" label="Description" :value="$category->description" />
                </div>
                <div x-data="imagePreview(@js($category->image ? [$category->image_url] : []))">
                    <x-admin.field name="image" type="file" label="Image" accept="image/jpeg,image/png,image/webp" @change="pick($event)"
                                   hint="Shown in “Shop by category”. JPG, PNG or WebP, max {{ number_format(config('shop.uploads.image_max_kb') / 1024, 0) }} MB." />
                    <template x-for="url in previews" :key="url">
                        <img :src="url" alt="Category image preview" class="mt-3 aspect-[4/3] w-40 rounded-lg border border-line object-cover">
                    </template>
                </div>
                <div class="space-y-4">
                    <x-admin.field name="sort_order" type="number" min="0" max="9999" label="Sort order" :value="$category->sort_order ?? 0" hint="Lower numbers come first." />
                    <x-admin.toggle name="is_active" label="Visible in the store" :checked="$category->is_active" />
                </div>
            </div>
            <div class="flex flex-wrap gap-2 border-t border-line px-5 py-4">
                <button type="submit" class="a-btn a-btn-primary">{{ $editing ? 'Save changes' : 'Create category' }}</button>
                <a href="{{ route('admin.categories.index') }}" class="a-btn">Cancel</a>
            </div>
        </div>
    </form>
@endsection
