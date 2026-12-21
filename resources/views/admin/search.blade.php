@extends('layouts.admin')

@section('title', 'Search')
@section('subtitle', $q !== '' ? 'Results for “'.$q.'”' : 'Search orders, products and customers')

@php $total = $products->count() + $orders->count() + $customers->count(); @endphp

@section('content')
    @if (mb_strlen($q) < 2)
        <div class="a-card"><x-admin.empty icon="search" title="Type at least 2 characters">Use the search field in the top bar: an order number, a product name or SKU, a customer name or e-mail.</x-admin.empty></div>
    @elseif ($total === 0)
        <div class="a-card"><x-admin.empty icon="search" title="No results">Nothing matches “{{ $q }}” in the modules you have access to.</x-admin.empty></div>
    @else
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            @if ($orders->isNotEmpty())
                <section class="a-card">
                    <div class="a-card-head"><h2 class="a-card-title">Orders</h2><x-badge>{{ $orders->count() }}</x-badge></div>
                    <ul class="divide-y divide-line">
                        @foreach ($orders as $order)
                            <li>
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-stone-50">
                                    <span class="min-w-0">
                                        <span class="block font-medium">#{{ $order->order_number }}</span>
                                        <span class="block truncate text-xs text-ink-faint">{{ $order->customer_name }} · {{ $order->created_at->format('M j, Y') }}</span>
                                    </span>
                                    <span class="text-right">
                                        <span class="block font-medium">{{ money($order->total) }}</span>
                                        <x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($products->isNotEmpty())
                <section class="a-card">
                    <div class="a-card-head"><h2 class="a-card-title">Products</h2><x-badge>{{ $products->count() }}</x-badge></div>
                    <ul class="divide-y divide-line">
                        @foreach ($products as $product)
                            <li>
                                <a href="{{ route('admin.products.edit', $product) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-stone-50">
                                    <img src="{{ $product->image_url }}" alt="" class="a-thumb" loading="lazy">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-medium">{{ $product->name }}</span>
                                        <span class="block text-xs text-ink-faint">{{ $product->sku }}</span>
                                    </span>
                                    <span class="font-medium">{{ money($product->effective_price) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($customers->isNotEmpty())
                <section class="a-card">
                    <div class="a-card-head"><h2 class="a-card-title">Customers</h2><x-badge>{{ $customers->count() }}</x-badge></div>
                    <ul class="divide-y divide-line">
                        @foreach ($customers as $customer)
                            <li>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-stone-50">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-accent-soft text-xs font-semibold text-brand">{{ $customer->initials }}</span>
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium">{{ $customer->name }}</span>
                                        <span class="block truncate text-xs text-ink-faint">{{ $customer->email }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    @endif
@endsection
