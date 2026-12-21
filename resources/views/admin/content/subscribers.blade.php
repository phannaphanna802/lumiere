@extends('layouts.admin')

@section('title', 'Newsletter subscribers')
@section('subtitle', $activeCount.' active '.Str::plural('subscriber', $activeCount))

@section('actions')
    <a href="{{ route('admin.subscribers.export') }}" class="a-btn"><x-icon name="download" size="15" /> Export CSV</a>
@endsection

@section('content')
    <div class="a-card max-w-4xl">
        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>E-mail</th><th>Subscribed</th><th>Status</th><th class="w-12"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($subscribers as $subscriber)
                        <tr>
                            <td class="font-medium">{{ $subscriber->email }}</td>
                            <td class="whitespace-nowrap text-ink-soft">{{ $subscriber->subscribed_at?->format('M j, Y') ?? '—' }}</td>
                            <td><x-badge :color="$subscriber->is_subscribed ? 'green' : 'slate'">{{ $subscriber->is_subscribed ? 'Subscribed' : 'Unsubscribed' }}</x-badge></td>
                            <td class="text-right"><x-admin.delete :action="route('admin.subscribers.destroy', $subscriber)" confirm="Remove {{ $subscriber->email }} from the list?" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-admin.empty icon="mail" title="No subscribers yet">Visitors can subscribe from the newsletter section of the store.</x-admin.empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $subscribers->links('admin.partials.pagination') }}
    </div>
@endsection
