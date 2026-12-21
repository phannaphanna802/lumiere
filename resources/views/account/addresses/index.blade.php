@extends('layouts.account')

@section('title', __('My addresses'))
@section('heading', __('Saved addresses'))

@section('account')
    <div class="grid gap-5 sm:grid-cols-2">
        @foreach ($addresses as $address)
            <article class="card flex flex-col">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-serif text-2xl">{{ $address->label }}</h2>
                    @if ($address->is_default) <x-badge color="green">{{ __('Default') }}</x-badge> @endif
                </div>
                <p class="mt-4 flex-1 text-sm leading-relaxed text-espresso-soft">
                    <span class="font-medium text-espresso">{{ $address->recipient_name }}</span><br>
                    {{ $address->one_line }}<br>{{ $address->phone }}
                </p>
                <div class="mt-6 flex items-center gap-5 border-t border-line pt-4 text-sm">
                    <a href="{{ route('account.addresses.edit', $address) }}" class="flex min-h-11 items-center gap-2 hover:text-champagne-deep"><x-icon name="edit" :size="15" /> {{ __('Edit') }}</a>
                    <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" onsubmit="return confirm(@js(__('Remove this address?')))">
                        @csrf @method('DELETE')
                        <button type="submit" class="flex min-h-11 items-center gap-2 text-espresso-soft hover:text-red-700"><x-icon name="trash" :size="15" /> {{ __('Remove') }}</button>
                    </form>
                </div>
            </article>
        @endforeach
        <a href="{{ route('account.addresses.create') }}" class="grid min-h-48 place-items-center rounded-3xl border border-dashed border-espresso/25 text-center transition hover:border-espresso hover:bg-white">
            <span><span class="mx-auto grid size-12 place-items-center rounded-full bg-cream"><x-icon name="plus" /></span><span class="mt-4 block text-sm">{{ __('Add a new address') }}</span></span>
        </a>
    </div>
@endsection
