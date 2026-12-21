@extends('layouts.admin')

@section('title', 'Notifications')
@section('subtitle', 'New orders, payment slips, low stock, reviews and messages')

@section('actions')
    @if (auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf
            <button type="submit" class="a-btn"><x-icon name="check" size="15" /> Mark all as read</button>
        </form>
    @endif
@endsection

@section('content')
    <div class="a-card max-w-4xl">
        <ul class="divide-y divide-line">
            @forelse ($notifications as $notification)
                <li>
                    <a href="{{ route('admin.notifications.open', $notification->id) }}" class="flex gap-4 px-5 py-4 transition hover:bg-stone-50 {{ $notification->read_at ? '' : 'bg-accent-soft/40' }}">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full {{ $notification->read_at ? 'bg-stone-100 text-ink-faint' : 'bg-accent-soft text-accent' }}"><x-icon :name="$notification->data['icon'] ?? 'bell'" size="16" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[0.84rem] {{ $notification->read_at ? '' : 'font-semibold' }}">{{ $notification->data['title'] ?? 'Notification' }}</span>
                            <span class="block text-[0.82rem] text-ink-soft">{{ $notification->data['message'] ?? '' }}</span>
                        </span>
                        <span class="shrink-0 whitespace-nowrap text-xs text-ink-faint">{{ $notification->created_at->diffForHumans(short: true) }}</span>
                        @unless ($notification->read_at)
                            <span class="mt-1.5 size-2 shrink-0 rounded-full bg-accent" title="Unread"></span>
                        @endunless
                    </a>
                </li>
            @empty
                <li><x-admin.empty icon="bell" title="No notifications yet">You will be notified here about new orders, payment slips and low stock.</x-admin.empty></li>
            @endforelse
        </ul>
        {{ $notifications->links('admin.partials.pagination') }}
    </div>
@endsection
