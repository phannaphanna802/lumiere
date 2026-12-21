@extends('layouts.admin')

@section('title', 'Message')
@section('heading', $message->subject)
@section('subtitle', 'Received '.$message->created_at->format('F j, Y \a\t H:i'))
@section('back')
    <a href="{{ route('admin.messages.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Messages</a>
@endsection

@section('actions')
    <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}" class="a-btn a-btn-primary"><x-icon name="mail" size="15" /> Reply by e-mail</a>
@endsection

@section('content')
    <div class="grid max-w-5xl grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="a-card lg:col-span-2">
            <div class="a-card-head"><h2 class="a-card-title">Message</h2></div>
            {{-- Visitor text is escaped; whitespace-pre-line keeps the line breaks. --}}
            <p class="a-card-body whitespace-pre-line leading-relaxed">{{ $message->message }}</p>
        </section>

        <div class="space-y-5">
            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Sender</h2></div>
                <dl class="a-dl a-card-body space-y-3">
                    <div><dt>Name</dt><dd>{{ $message->name }}</dd></div>
                    <div><dt>E-mail</dt><dd><a href="mailto:{{ $message->email }}" class="a-link break-all">{{ $message->email }}</a></dd></div>
                    <div><dt>Phone</dt><dd>{{ $message->phone ?: '—' }}</dd></div>
                    <div><dt>Account</dt><dd>{{ $message->user ? 'Registered customer' : 'Guest visitor' }}</dd></div>
                </dl>
            </section>

            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Status</h2></div>
                <form method="POST" action="{{ route('admin.messages.update', $message) }}" class="a-card-body space-y-3">
                    @csrf @method('PATCH')
                    <x-admin.field name="status" :options="['new' => 'New', 'read' => 'Read', 'replied' => 'Replied']" :value="$message->status" aria-label="Status" />
                    <button type="submit" class="a-btn w-full">Update status</button>
                </form>
                <div class="border-t border-line px-5 py-4">
                    <x-admin.delete :action="route('admin.messages.destroy', $message)" :icon="false" label="Delete message" confirm="Delete this message?" class="w-full" />
                </div>
            </section>
        </div>
    </div>
@endsection
