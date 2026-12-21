@extends('layouts.admin')

@php
    $editing = $user->exists;
    $isSelf = $editing && $user->is(auth()->user());
    $canAssignSuper = auth()->user()->can('assignSuperAdmin', \App\Models\User::class);
@endphp

@section('title', $editing ? 'Edit user' : 'New user')
@section('heading', $editing ? $user->name : 'New user')
@section('back')
    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Users</a>
@endsection

@section('content')
    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-3xl">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="a-card">
            <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-admin.field name="name" label="Name" :value="$user->name" required maxlength="120" autocomplete="off" />
                <x-admin.field name="email" type="email" label="E-mail" :value="$user->email" required maxlength="190" autocomplete="off" />
                <x-admin.field name="password" type="password" :label="$editing ? 'New password' : 'Password'" :required="! $editing" autocomplete="new-password"
                               :hint="$editing ? 'Leave empty to keep the current password.' : 'At least 8 characters with letters and numbers.'" />
                <x-admin.field name="password_confirmation" type="password" label="Confirm password" :required="! $editing" autocomplete="new-password" />
            </div>

            <fieldset class="border-t border-line px-5 py-5">
                <legend class="a-label float-left mb-3 w-full">Role <span class="text-rose-600" aria-hidden="true">*</span></legend>
                <div class="clear-both grid grid-cols-1 gap-3 sm:grid-cols-3">
                    @foreach ($roles as $role)
                        @php $locked = $role->slug === 'super-admin' && ! $canAssignSuper; @endphp
                        <label class="flex cursor-pointer gap-3 rounded-lg border border-line p-3 transition has-[:checked]:border-accent has-[:checked]:bg-accent-soft {{ $locked ? 'cursor-not-allowed opacity-50' : '' }}">
                            <input type="radio" name="role_id" value="{{ $role->id }}" class="mt-0.5 accent-brand" required @disabled($locked)
                                   @checked((int) old('role_id', $user->roles->first()?->id) === $role->id)>
                            <span>
                                <span class="block text-[0.84rem] font-medium">{{ $role->name }}</span>
                                <span class="mt-0.5 block text-xs text-ink-soft">{{ $role->description }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('role_id') <p class="a-error">{{ $message }}</p> @enderror
            </fieldset>

            <div class="border-t border-line px-5 py-5">
                @if ($isSelf)
                    <input type="hidden" name="is_active" value="1">
                    <p class="text-xs text-ink-soft">You cannot deactivate your own account.</p>
                @else
                    <x-admin.toggle name="is_active" label="Account is active" :checked="$user->is_active" hint="Deactivated users are signed out and cannot sign in." />
                @endif
            </div>

            <div class="flex flex-wrap gap-2 border-t border-line px-5 py-4">
                <button type="submit" class="a-btn a-btn-primary">{{ $editing ? 'Save changes' : 'Create user' }}</button>
                <a href="{{ route('admin.users.index') }}" class="a-btn">Cancel</a>
            </div>
        </div>
    </form>
@endsection
