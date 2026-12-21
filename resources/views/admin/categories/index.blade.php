@extends('layouts.admin')

@section('title', 'Categories')
@section('subtitle', 'Group products for the shop navigation and filters')

@section('actions')
    <a href="{{ route('admin.categories.create') }}" class="a-btn a-btn-primary"><x-icon name="plus" size="15" /> New category</a>
@endsection

@section('content')
    <div class="a-card">
        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>Category</th><th>Slug</th><th class="text-right">Products</th><th class="text-right">Order</th><th>Status</th><th class="w-20"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $category->image_url }}" alt="" class="a-thumb" loading="lazy">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="font-medium hover:underline">{{ $category->name }}</a>
                                        <p class="max-w-md truncate text-xs text-ink-faint">{{ $category->description }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-ink-soft">{{ $category->slug }}</td>
                            <td class="text-right">{{ $category->products_count }}</td>
                            <td class="text-right">{{ $category->sort_order }}</td>
                            <td><x-badge :color="$category->is_active ? 'green' : 'slate'">{{ $category->is_active ? 'Active' : 'Hidden' }}</x-badge></td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="a-icon-btn" title="Edit" aria-label="Edit {{ $category->name }}"><x-icon name="edit" size="16" /></a>
                                    <x-admin.delete :action="route('admin.categories.destroy', $category)" confirm="Delete the category &quot;{{ $category->name }}&quot;?" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-admin.empty icon="layers" title="No categories yet">Create a category before adding products.</x-admin.empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $categories->links('admin.partials.pagination') }}
    </div>
@endsection
