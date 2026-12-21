@extends('layouts.admin')

@section('title', $config['label'])
@section('subtitle', 'Small lists used by the product form, the shop filters and the homepage')

@php
    $fields = $config['fields'];
    $has = fn (string $field) => in_array($field, $fields, true);
    // Re-open the form that failed validation: "new" or the id of the edited row.
    $failed = $errors->any() ? old('_form', 'new') : null;
@endphp

@section('content')
    <nav class="mb-5 flex flex-wrap gap-1" aria-label="Attribute lists">
        @foreach ($types as $key => $definition)
            <a href="{{ route('admin.attributes.index', $key) }}" class="a-tab" @if ($key === $type) aria-current="page" @endif>{{ $definition['label'] }}</a>
        @endforeach
    </nav>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3" x-data="{ editing: @js($failed && $failed !== 'new' ? (int) $failed : null) }">
        {{-- List --}}
        <section class="a-card xl:col-span-2">
            <div class="a-table-wrap">
                <table class="a-table">
                    <thead><tr><th>{{ $config['singular'] }}</th><th class="text-right">Products</th>@if ($has('is_featured'))<th>Homepage</th>@endif<th class="w-20"><span class="sr-only">Actions</span></th></tr></thead>
                    @forelse ($items as $item)
                        <tbody class="border-b border-line last:border-b-0">
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        @if ($has('image'))
                                            <img src="{{ $item->image_url }}" alt="" class="a-thumb" loading="lazy">
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-medium">{{ $item->name }}</p>
                                            <p class="max-w-md truncate text-xs text-ink-faint">{{ $item->benefit ?? $item->tagline ?? $item->description }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-right">{{ $item->products_count }}</td>
                                @if ($has('is_featured'))
                                    <td><x-badge :color="$item->is_featured ? 'green' : 'slate'">{{ $item->is_featured ? 'Featured' : 'Hidden' }}</x-badge></td>
                                @endif
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" class="a-icon-btn" @click="editing = editing === {{ $item->id }} ? null : {{ $item->id }}" :aria-expanded="editing === {{ $item->id }}" aria-label="Edit {{ $item->name }}"><x-icon name="edit" size="16" /></button>
                                        <x-admin.delete :action="route('admin.attributes.destroy', [$type, $item->id])" confirm="Delete &quot;{{ $item->name }}&quot;? It is removed from {{ $item->products_count }} product(s)." />
                                    </div>
                                </td>
                            </tr>
                            <tr x-cloak x-show="editing === {{ $item->id }}" class="!bg-stone-50/70">
                                <td colspan="{{ $has('is_featured') ? 4 : 3 }}">
                                    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.attributes.update', [$type, $item->id]) }}" class="grid grid-cols-1 gap-3 py-2 sm:grid-cols-2">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="_form" value="{{ $item->id }}">
                                        @php $mine = (string) $failed === (string) $item->id; @endphp
                                        @include('admin.attributes.fields', ['item' => $item, 'prefix' => 'e'.$item->id, 'useOld' => $mine])
                                        <div class="flex gap-2 sm:col-span-2">
                                            <button type="submit" class="a-btn a-btn-primary a-btn-sm">Save</button>
                                            <button type="button" class="a-btn a-btn-sm" @click="editing = null">Cancel</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        </tbody>
                    @empty
                        <tbody><tr><td colspan="4"><x-admin.empty icon="droplet" title="Nothing defined yet">Use the form to add the first {{ Str::lower($config['singular']) }}.</x-admin.empty></td></tr></tbody>
                    @endforelse
                </table>
            </div>
        </section>

        {{-- Create --}}
        <section class="a-card self-start">
            <div class="a-card-head"><h2 class="a-card-title">Add {{ Str::lower($config['singular']) }}</h2></div>
            <form method="POST" enctype="multipart/form-data" action="{{ route('admin.attributes.store', $type) }}" class="a-card-body grid grid-cols-1 gap-4">
                @csrf
                <input type="hidden" name="_form" value="new">
                @include('admin.attributes.fields', ['item' => null, 'prefix' => 'new', 'useOld' => $failed === 'new'])
                <button type="submit" class="a-btn a-btn-primary">Add {{ Str::lower($config['singular']) }}</button>
            </form>
        </section>
    </div>
@endsection
