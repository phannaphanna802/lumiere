@extends('layouts.admin')

@section('title', 'Orders')
@section('subtitle', $orders->total().' '.Str::plural('order', $orders->total()).(array_filter($filters) ? ' match your filters' : ''))

@section('content')
    <nav class="mb-4 flex gap-1 overflow-x-auto pb-1" aria-label="Order status">
        <a href="{{ route('admin.orders.index') }}" class="a-tab" @if (empty($filters['status'])) aria-current="page" @endif>All</a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.orders.index', ['status' => $status->value]) }}" class="a-tab" @if (($filters['status'] ?? null) === $status->value) aria-current="page" @endif>{{ $status->label() }}</a>
        @endforeach
    </nav>

    <div class="a-card">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="grid grid-cols-1 gap-3 border-b border-line p-4 sm:grid-cols-2 lg:grid-cols-[1fr_11rem_10rem_10rem_auto]">
            @if (! empty($filters['status']))
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <x-admin.field name="q" type="search" :value="$filters['q'] ?? ''" placeholder="Order number, name or e-mail…" aria-label="Search orders" />
            <x-admin.field name="payment" :options="collect($paymentStatuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])" :value="$filters['payment'] ?? ''" placeholder="Any payment status" aria-label="Payment status" />
            <x-admin.field name="from" type="date" :value="$filters['from'] ?? ''" aria-label="From date" />
            <x-admin.field name="to" type="date" :value="$filters['to'] ?? ''" aria-label="To date" />
            <div class="flex gap-2">
                <button type="submit" class="a-btn"><x-icon name="filter" size="15" /> Filter</button>
                @if (array_filter($filters))
                    <a href="{{ route('admin.orders.index') }}" class="a-btn a-btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Items</th><th>Payment</th><th>Status</th><th class="text-right">Total</th><th class="w-12"><span class="sr-only">Open</span></th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $order->id) }}" class="font-medium hover:underline">#{{ $order->order_number }}</a></td>
                            <td class="whitespace-nowrap text-ink-soft">{{ $order->created_at->format('M j, Y') }}<span class="block text-xs text-ink-faint">{{ $order->created_at->format('H:i') }}</span></td>
                            <td>{{ $order->customer_name }}<span class="block text-xs text-ink-faint">{{ $order->customer_email }}</span></td>
                            <td>{{ $order->items_count }}</td>
                            <td>
                                <x-badge :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</x-badge>
                                <span class="mt-1 block text-xs text-ink-faint">{{ $order->payment_method->label() }}</span>
                            </td>
                            <td><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                            <td class="text-right font-medium">{{ money($order->total) }}</td>
                            <td><a href="{{ route('admin.orders.show', $order->id) }}" class="a-icon-btn" aria-label="Open order {{ $order->order_number }}"><x-icon name="chevron-right" size="16" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-admin.empty icon="bag" title="No orders found">Orders appear here as soon as customers check out.</x-admin.empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links('admin.partials.pagination') }}
    </div>
@endsection
