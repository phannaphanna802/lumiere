@extends('layouts.admin')

@section('title', 'Activity log')
@section('subtitle', 'Who changed what — an audit trail of sensitive actions')

@section('content')
    <div class="a-card">
        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>When</th><th>User</th><th>Action</th><th>Description</th><th>IP address</th></tr></thead>
                <tbody>
                    @forelse ($activities as $activity)
                        <tr>
                            <td class="whitespace-nowrap text-ink-soft">{{ $activity->created_at->format('M j, Y') }}<span class="block text-xs text-ink-faint">{{ $activity->created_at->format('H:i:s') }}</span></td>
                            <td class="whitespace-nowrap">{{ $activity->user?->name ?? 'System' }}</td>
                            <td><span class="rounded-md bg-stone-100 px-2 py-1 font-mono text-[0.7rem]">{{ $activity->action }}</span></td>
                            <td>{{ $activity->description }}</td>
                            <td class="font-mono text-xs text-ink-faint">{{ $activity->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-admin.empty icon="activity" title="No activity recorded yet" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $activities->links('admin.partials.pagination') }}
    </div>
@endsection
