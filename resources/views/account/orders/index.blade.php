@extends('layouts.account')

@section('title', __('My orders'))
@section('heading', __('Order history'))

@section('account')
    <div class="space-y-4">
        @forelse ($orders as $order)
            @include('partials.order-card')
        @empty
            <div class="rounded-3xl border border-dashed border-line px-6 py-16 text-center">
                <p class="font-serif text-3xl">{{ __('No orders yet') }}</p>
                <a href="{{ route('shop.index') }}" class="btn btn-primary btn-sm mt-6">{{ __('Start shopping') }}</a>
            </div>
        @endforelse
    </div>
    <div class="mt-10">{{ $orders->links('partials.pagination') }}</div>
@endsection
