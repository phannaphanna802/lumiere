@extends('layouts.admin')

@section('title', 'Pages')
@section('subtitle', 'Legal and policy pages linked in the store footer')

@section('content')
    <div class="a-card">
        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>Page</th><th>Address</th><th>Last updated</th><th class="w-24"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($pages as $page)
                        <tr>
                            <td><a href="{{ route('admin.pages.edit', $page) }}" class="font-medium hover:underline">{{ $page->title }}</a></td>
                            <td class="font-mono text-xs text-ink-soft">/{{ $page->slug }}</td>
                            <td class="text-ink-soft">{{ $page->updated_at?->diffForHumans() }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('pages.show', $page->slug) }}" target="_blank" rel="noopener" class="a-icon-btn" title="View page" aria-label="View {{ $page->title }}"><x-icon name="external" size="16" /></a>
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="a-icon-btn" title="Edit" aria-label="Edit {{ $page->title }}"><x-icon name="edit" size="16" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-admin.empty icon="file" title="No pages">Run “php artisan db:seed --class=PageSeeder” to create the policy pages.</x-admin.empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
