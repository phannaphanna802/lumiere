@extends('layouts.admin')

@section('title', 'Users')
@section('subtitle', 'People who can sign in to this dashboard')

@section('actions')
    <a href="{{ route('admin.roles.index') }}" class="a-btn"><x-icon name="key" size="15" /> Roles &amp; permissions</a>
    <a href="{{ route('admin.users.create') }}" class="a-btn a-btn-primary"><x-icon name="plus" size="15" /> New user</a>
@endsection

@php $roleColors = ['super-admin' => 'violet', 'admin' => 'blue', 'staff' => 'slate']; @endphp

@section('content')
    <div class="a-card">
        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>User</th><th>Role</th><th>Last sign-in</th><th>Status</th><th class="w-20"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        @php $role = $user->roles->first(); @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand text-xs font-semibold text-white">{{ $user->initials }}</span>
                                    <div class="min-w-0">
                                        <p class="font-medium">{{ $user->name }} @if ($user->is(auth()->user()))<span class="ml-1 text-xs font-normal text-ink-faint">(you)</span>@endif</p>
                                        <p class="truncate text-xs text-ink-faint">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td><x-badge :color="$roleColors[$role?->slug] ?? 'slate'">{{ $role?->name ?? 'No role' }}</x-badge></td>
                            <td class="whitespace-nowrap text-ink-soft">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td><x-badge :color="$user->is_active ? 'green' : 'red'">{{ $user->is_active ? 'Active' : 'Deactivated' }}</x-badge></td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    @can('update', $user)
                                        <a href="{{ route('admin.users.edit', $user) }}" class="a-icon-btn" title="Edit" aria-label="Edit {{ $user->name }}"><x-icon name="edit" size="16" /></a>
                                    @endcan
                                    @can('delete', $user)
                                        <x-admin.delete :action="route('admin.users.destroy', $user)" confirm="Delete the user {{ $user->email }}? They lose access to the dashboard." />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links('admin.partials.pagination') }}
    </div>
@endsection
