@extends('layouts.admin')

@section('title', 'FAQ')
@section('subtitle', 'Questions shown on the public FAQ page, grouped by category')

@section('actions')
    <a href="{{ route('faq') }}" target="_blank" rel="noopener" class="a-btn"><x-icon name="external" size="15" /> View page</a>
    <a href="{{ route('admin.faqs.create') }}" class="a-btn a-btn-primary"><x-icon name="plus" size="15" /> New question</a>
@endsection

@section('content')
    <div class="a-card">
        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>Question</th><th>Category</th><th class="text-right">Order</th><th>Status</th><th class="w-20"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($faqs as $faq)
                        <tr>
                            <td>
                                <a href="{{ route('admin.faqs.edit', $faq) }}" class="font-medium hover:underline">{{ $faq->question }}</a>
                                <p class="max-w-xl truncate text-xs text-ink-faint">{{ $faq->answer }}</p>
                            </td>
                            <td class="whitespace-nowrap">{{ $faq->category }}</td>
                            <td class="text-right">{{ $faq->sort_order }}</td>
                            <td><x-badge :color="$faq->is_active ? 'green' : 'slate'">{{ $faq->is_active ? 'Published' : 'Hidden' }}</x-badge></td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.faqs.edit', $faq) }}" class="a-icon-btn" title="Edit" aria-label="Edit question"><x-icon name="edit" size="16" /></a>
                                    <x-admin.delete :action="route('admin.faqs.destroy', $faq)" confirm="Delete this question?" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-admin.empty icon="help" title="No questions yet" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $faqs->links('admin.partials.pagination') }}
    </div>
@endsection
