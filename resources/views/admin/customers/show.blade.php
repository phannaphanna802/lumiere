@extends('layouts.admin')

@section('title', $customer->name)
@section('subtitle', 'Customer since '.$customer->created_at->format('F j, Y'))
@section('back')
    <a href="{{ route('admin.customers.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Customers</a>
@endsection

@section('actions')
    <x-badge :color="$customer->is_active ? 'green' : 'red'" class="!px-3 !py-1.5 !text-xs">{{ $customer->is_active ? 'Active' : 'Deactivated' }}</x-badge>
    <form method="POST" action="{{ route('admin.customers.status', $customer) }}"
          data-confirm="{{ $customer->is_active ? 'Deactivate this customer? They will be signed out and can no longer sign in.' : 'Reactivate this customer?' }}">
        @csrf @method('PATCH')
        <button type="submit" class="a-btn {{ $customer->is_active ? 'a-btn-danger' : 'a-btn-primary' }}">{{ $customer->is_active ? 'Deactivate account' : 'Activate account' }}</button>
    </form>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-admin.stat label="Orders" :value="$orders->total()" icon="bag" hint="All statuses" />
        <x-admin.stat label="Total spent" :value="money($totalSpent)" icon="dollar" tone="green" hint="Confirmed to delivered orders" />
        <x-admin.stat label="Reviews written" :value="$reviewsCount" icon="star" tone="blue" />
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
        <section class="a-card xl:col-span-2">
            <div class="a-card-head"><h2 class="a-card-title">Order history</h2></div>
            <div class="a-table-wrap">
                <table class="a-table">
                    <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Payment</th><th>Status</th><th class="text-right">Total</th></tr></thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td>
                                    @can('orders.manage')
                                        <a href="{{ route('admin.orders.show', $order->id) }}" class="font-medium hover:underline">#{{ $order->order_number }}</a>
                                    @else
                                        <span class="font-medium">#{{ $order->order_number }}</span>
                                    @endcan
                                </td>
                                <td class="whitespace-nowrap text-ink-soft">{{ $order->created_at->format('M j, Y') }}</td>
                                <td>{{ $order->items_count }}</td>
                                <td><x-badge :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</x-badge></td>
                                <td><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                                <td class="text-right font-medium">{{ money($order->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-admin.empty icon="bag" title="No orders yet" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $orders->links('admin.partials.pagination') }}
        </section>

        <div class="space-y-5">
            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Contact</h2></div>
                <dl class="a-dl a-card-body space-y-3">
                    <div><dt>E-mail</dt><dd><a href="mailto:{{ $customer->email }}" class="a-link break-all">{{ $customer->email }}</a>
                        <x-badge :color="$customer->email_verified_at ? 'green' : 'amber'" class="ml-1">{{ $customer->email_verified_at ? 'Verified' : 'Unverified' }}</x-badge></dd></div>
                    <div><dt>Phone</dt><dd>{{ $customer->profile?->phone ?: '—' }}</dd></div>
                    <div><dt>Skin type</dt><dd>{{ $customer->profile?->skinType?->name ?? '—' }}</dd></div>
                    <div><dt>Marketing e-mails</dt><dd>{{ $customer->profile?->marketing_opt_in ? 'Subscribed' : 'Not subscribed' }}</dd></div>
                    <div><dt>Last sign-in</dt><dd>{{ $customer->last_login_at?->diffForHumans() ?? 'Never' }}</dd></div>
                </dl>
            </section>

            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Saved addresses</h2></div>
                <ul class="divide-y divide-line">
                    @forelse ($customer->addresses as $address)
                        <li class="px-5 py-3">
                            <p class="text-[0.84rem] font-medium">{{ $address->label ?: 'Address' }} @if ($address->is_default)<x-badge color="blue" class="ml-1">Default</x-badge>@endif</p>
                            <p class="mt-1 text-xs text-ink-soft">{{ $address->recipient_name }} · {{ $address->phone }}<br>{{ $address->one_line }}</p>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-xs text-ink-soft">No saved addresses.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
