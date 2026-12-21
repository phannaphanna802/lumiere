@extends('layouts.admin')

@section('title', 'Messages')
@section('subtitle', 'Sent through the contact form of the store')

@php $colors = ['new' => 'amber', 'read' => 'slate', 'replied' => 'green']; @endphp

@section('content')
    <div class="a-card">
        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>From</th><th>Subject</th><th>Received</th><th>Status</th><th class="w-20"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($messages as $message)
                        <tr class="{{ $message->status === 'new' ? 'font-medium' : '' }}">
                            <td>{{ $message->name }}<span class="block text-xs font-normal text-ink-faint">{{ $message->email }}</span></td>
                            <td>
                                <a href="{{ route('admin.messages.show', $message) }}" class="hover:underline">{{ $message->subject }}</a>
                                <p class="max-w-md truncate text-xs font-normal text-ink-faint">{{ $message->message }}</p>
                            </td>
                            <td class="whitespace-nowrap font-normal text-ink-soft">{{ $message->created_at->diffForHumans() }}</td>
                            <td><x-badge :color="$colors[$message->status] ?? 'slate'">{{ ucfirst($message->status) }}</x-badge></td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.messages.show', $message) }}" class="a-icon-btn" title="Read" aria-label="Read message"><x-icon name="eye" size="16" /></a>
                                    <x-admin.delete :action="route('admin.messages.destroy', $message)" confirm="Delete this message?" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-admin.empty icon="message" title="Inbox is empty" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $messages->links('admin.partials.pagination') }}
    </div>
@endsection
