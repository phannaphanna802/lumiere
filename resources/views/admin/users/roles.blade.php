@extends('layouts.admin')

@section('title', 'Roles & permissions')
@section('subtitle', 'Which role may open which module of this dashboard')
@section('back')
    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Users</a>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        @foreach ($roles as $role)
            @php
                $locked = $role->slug === 'super-admin';
                $granted = $role->permissions->pluck('id');
            @endphp
            <section class="a-card flex flex-col">
                <div class="a-card-head">
                    <div>
                        <h2 class="a-card-title">{{ $role->name }}</h2>
                        <p class="text-xs text-ink-soft">{{ $role->description }}</p>
                    </div>
                    <x-badge color="slate">{{ $role->users_count }} {{ Str::plural('user', $role->users_count) }}</x-badge>
                </div>
                <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="flex flex-1 flex-col">
                    @csrf @method('PUT')
                    <div class="a-card-body flex-1 space-y-5">
                        @foreach ($permissions as $group => $items)
                            <fieldset>
                                <legend class="mb-2 text-[0.68rem] font-semibold uppercase tracking-wider text-ink-faint">{{ $group }}</legend>
                                <div class="space-y-2">
                                    @foreach ($items as $permission)
                                        <label class="flex items-center gap-2.5 text-[0.84rem] {{ $locked ? 'text-ink-soft' : '' }}">
                                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" class="a-check"
                                                   @checked($locked || $granted->contains($permission->id)) @disabled($locked)>
                                            {{ $permission->name }}
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                    <div class="border-t border-line px-5 py-4">
                        @if ($locked)
                            <p class="flex items-center gap-2 text-xs text-ink-soft"><x-icon name="lock" size="14" /> The Super Admin always has every permission.</p>
                        @else
                            <button type="submit" class="a-btn a-btn-primary">Save {{ $role->name }}</button>
                        @endif
                    </div>
                </form>
            </section>
        @endforeach
    </div>
@endsection
