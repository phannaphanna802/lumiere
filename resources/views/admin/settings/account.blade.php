@extends('layouts.admin')

@section('title', 'My account')
@section('subtitle', 'Your admin profile and password')

@php $me = auth()->user(); @endphp

@section('content')
    <div class="grid max-w-4xl grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">Profile</h2></div>
            <dl class="a-dl a-card-body space-y-3">
                <div><dt>Name</dt><dd>{{ $me->name }}</dd></div>
                <div><dt>E-mail</dt><dd>{{ $me->email }}</dd></div>
                <div><dt>Role</dt><dd>{{ $me->roles->pluck('name')->join(', ') ?: '—' }}</dd></div>
                <div><dt>Last sign-in</dt><dd>{{ $me->last_login_at?->format('M j, Y H:i') ?? '—' }}</dd></div>
            </dl>
            <p class="border-t border-line px-5 py-3 text-xs text-ink-soft">Name, e-mail and role are managed by a Super Admin under System → Users.</p>
        </section>

        <section class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">Change password</h2></div>
            <form method="POST" action="{{ route('admin.password.update') }}" class="a-card-body space-y-4">
                @csrf @method('PUT')
                <x-admin.field name="current_password" type="password" label="Current password" bag="password" required autocomplete="current-password" />
                <x-admin.field name="password" type="password" label="New password" bag="password" required autocomplete="new-password" hint="At least 8 characters with letters and numbers." />
                <x-admin.field name="password_confirmation" type="password" label="Confirm new password" bag="password" required autocomplete="new-password" />
                <button type="submit" class="a-btn a-btn-primary">Change password</button>
                <p class="text-xs text-ink-faint">Your other devices are signed out after the change.</p>
            </form>
        </section>
    </div>
@endsection
