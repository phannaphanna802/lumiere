@extends('layouts.admin')

@section('title', 'Dashboard')
@section('subtitle', 'Store performance at a glance · '.now()->format('l, F j, Y'))

@section('actions')
    @can('reports.view')
        <a href="{{ route('admin.reports.index') }}" class="a-btn"><x-icon name="chart" size="15" /> Reports</a>
    @endcan
    @can('products.manage')
        <a href="{{ route('admin.products.create') }}" class="a-btn a-btn-primary"><x-icon name="plus" size="15" /> New product</a>
    @endcan
@endsection

@php
    $symbol = setting('currency_symbol', '$');
    $canOrders = auth()->user()->can('orders.manage');

    // Chart definitions (rendered by resources/js/admin.js with Chart.js).
    $chartDaily = [
        'type' => 'line', 'money' => true, 'currency' => $symbol, 'labels' => $charts['daily']['labels'],
        'datasets' => [
            ['label' => 'Revenue', 'data' => $charts['daily']['revenue'], 'color' => 'brand'],
            ['label' => 'Orders', 'data' => $charts['daily']['orders'], 'color' => 'champagne', 'type' => 'bar', 'axis' => 'y1'],
        ],
    ];
    $statusCounts = array_filter($charts['status']);
    $chartStatus = [
        'type' => 'doughnut', 'labels' => array_keys($statusCounts),
        'datasets' => [['label' => 'Orders', 'data' => array_values($statusCounts)]],
    ];
    $chartMonthly = [
        'type' => 'bar', 'money' => true, 'currency' => $symbol, 'legend' => false, 'labels' => $charts['monthly']['labels'],
        'datasets' => [['label' => 'Revenue', 'data' => $charts['monthly']['revenue'], 'color' => 'accent']],
    ];
@endphp

@section('content')
    {{-- KPI cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-admin.stat label="Total revenue" :value="money($stats['revenue'])" icon="dollar" tone="green" hint="Confirmed, processing, shipped and delivered orders" />
        <x-admin.stat label="Total orders" :value="number_format($stats['orders'])" icon="bag" :href="$canOrders ? route('admin.orders.index') : null" hint="All time" />
        <x-admin.stat label="Customers" :value="number_format($stats['customers'])" icon="users" tone="blue" hint="Registered accounts" />
        <x-admin.stat label="Products" :value="number_format($stats['products'])" icon="box" hint="In the catalog" />
        <x-admin.stat label="Pending orders" :value="number_format($stats['pending'])" icon="clock" tone="amber" :href="$canOrders ? route('admin.orders.index', ['status' => 'pending']) : null" hint="Waiting for confirmation" />
        <x-admin.stat label="Low stock products" :value="number_format($stats['low_stock'])" icon="alert" :tone="$stats['low_stock'] ? 'red' : 'green'"
                      :href="auth()->user()->can('inventory.manage') ? route('admin.inventory.index', ['filter' => 'low']) : null" hint="At or below their threshold" />
    </div>

    {{-- This month --}}
    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-admin.stat label="Revenue this month" :value="money($thisMonth['revenue'])" icon="chart" :change="$thisMonth['revenue_change']" hint="No earlier data to compare" />
        <x-admin.stat label="Orders this month" :value="number_format($thisMonth['orders'])" icon="bag" :change="$thisMonth['orders_change']" hint="No earlier data to compare" />
        <x-admin.stat label="Average order value" :value="money($thisMonth['average'])" icon="tag" hint="This month" />
    </div>

    @if ($aiUsage['enabled'])
        <section class="a-card mt-6">
            <div class="a-card-head">
                <div>
                    <h2 class="a-card-title">AI usage overview</h2>
                    <p class="text-xs text-ink-soft">Current month · {{ ucfirst($aiUsage['provider']) }} · {{ $aiUsage['configured'] ? 'Connected' : 'API key not configured' }}</p>
                </div>
                @can('settings.manage')
                    <a href="{{ route('admin.ai-support.edit') }}" class="text-xs font-medium text-accent hover:underline">AI settings</a>
                @endcan
            </div>
            <div class="a-card-body grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                <div><p class="text-xs text-ink-soft">Monthly budget</p><p class="mt-1 text-2xl font-semibold">${{ number_format($aiUsage['budget'], 2) }}</p></div>
                <div><p class="text-xs text-ink-soft">Spent</p><p class="mt-1 text-2xl font-semibold">${{ number_format($aiUsage['spent'], 2) }}</p></div>
                <div><p class="text-xs text-ink-soft">Remaining</p><p class="mt-1 text-2xl font-semibold">${{ number_format($aiUsage['remaining'], 2) }}</p></div>
                <div><p class="text-xs text-ink-soft">AI requests</p><p class="mt-1 text-2xl font-semibold">{{ number_format($aiUsage['requests']) }}</p></div>
                <div class="sm:col-span-2 xl:col-span-4">
                    <div class="mb-2 flex items-center justify-between text-xs">
                        <span class="font-medium">Monthly spending</span>
                        <span>{{ $aiUsage['percent'] }}% used · ${{ number_format($aiUsage['budget'], 2) }} limit</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-stone-100" role="progressbar" aria-label="Monthly AI budget used" aria-valuenow="{{ $aiUsage['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full bg-accent transition-all" style="width: {{ $aiUsage['percent'] }}%"></div>
                    </div>
                    <p class="mt-2 text-xs text-ink-faint">Gemini spend is estimated from token usage. FAQ answers, product lookups, and cached replies do not consume Gemini tokens.</p>
                </div>
            </div>
        </section>
    @endif

    {{-- Charts --}}
    <div class="mt-6 grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="a-card xl:col-span-2">
            <div class="a-card-head">
                <div>
                    <h2 class="a-card-title">Revenue &amp; orders</h2>
                    <p class="text-xs text-ink-soft">Last 30 days</p>
                </div>
            </div>
            <div class="a-card-body">
                <x-admin.chart label="Revenue and orders of the last 30 days" :config="$chartDaily" />
            </div>
        </section>

        <section class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">Orders by status</h2></div>
            <div class="a-card-body">
                <x-admin.chart label="Orders by status" :config="$chartStatus" />
            </div>
        </section>

        <section class="a-card xl:col-span-2">
            <div class="a-card-head">
                <div>
                    <h2 class="a-card-title">Monthly sales</h2>
                    <p class="text-xs text-ink-soft">Last 12 months</p>
                </div>
            </div>
            <div class="a-card-body">
                <x-admin.chart label="Monthly sales" class="!h-64" :config="$chartMonthly" />
            </div>
        </section>

        <section class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">Best sellers</h2></div>
            <ol class="divide-y divide-line">
                @forelse ($bestSellers as $i => $row)
                    <li class="flex items-center gap-3 px-5 py-3">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-stone-100 text-xs font-semibold text-ink-soft">{{ $i + 1 }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium">{{ $row->product_name }}</span>
                            <span class="block text-xs text-ink-faint">{{ $row->sku }}</span>
                        </span>
                        <span class="text-right">
                            <span class="block font-medium">{{ (int) $row->units }} sold</span>
                            <span class="block text-xs text-ink-faint">{{ money($row->revenue) }}</span>
                        </span>
                    </li>
                @empty
                    <li><x-admin.empty icon="chart" title="No sales yet" /></li>
                @endforelse
            </ol>
        </section>
    </div>

    {{-- Tables --}}
    <div class="mt-6 grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="a-card xl:col-span-2">
            <div class="a-card-head">
                <h2 class="a-card-title">Recent orders</h2>
                @if ($canOrders)
                    <a href="{{ route('admin.orders.index') }}" class="text-xs font-medium text-accent hover:underline">View all</a>
                @endif
            </div>
            <div class="a-table-wrap">
                <table class="a-table">
                    <thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Payment</th><th class="text-right">Total</th></tr></thead>
                    <tbody>
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td>
                                    @if ($canOrders)
                                        <a href="{{ route('admin.orders.show', $order->id) }}" class="font-medium hover:underline">#{{ $order->order_number }}</a>
                                    @else
                                        <span class="font-medium">#{{ $order->order_number }}</span>
                                    @endif
                                    <span class="block text-xs text-ink-faint">{{ $order->created_at->diffForHumans() }}</span>
                                </td>
                                <td>{{ $order->customer_name }}</td>
                                <td><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                                <td><x-badge :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</x-badge></td>
                                <td class="text-right font-medium">{{ money($order->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-admin.empty icon="bag" title="No orders yet" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="space-y-4">
            <section class="a-card">
                <div class="a-card-head">
                    <h2 class="a-card-title">Low stock</h2>
                    @can('inventory.manage')
                        <a href="{{ route('admin.inventory.index', ['filter' => 'low']) }}" class="text-xs font-medium text-accent hover:underline">Manage</a>
                    @endcan
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($lowStockProducts as $product)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <img src="{{ $product->image_url }}" alt="" class="a-thumb" loading="lazy">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-medium">{{ $product->name }}</span>
                                <span class="block text-xs text-ink-faint">{{ $product->sku }}</span>
                            </span>
                            <x-badge :color="$product->available_stock > 0 ? 'amber' : 'red'">{{ $product->available_stock > 0 ? $product->available_stock.' left' : 'Sold out' }}</x-badge>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-xs text-ink-soft">All products are well stocked.</li>
                    @endforelse
                </ul>
            </section>

            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Recent activity</h2></div>
                <ul class="divide-y divide-line">
                    @forelse ($activities as $activity)
                        <li class="px-5 py-3">
                            <p class="text-[0.82rem]">{{ $activity->description }}</p>
                            <p class="mt-0.5 text-xs text-ink-faint">{{ $activity->user?->name ?? 'System' }} · {{ $activity->created_at->diffForHumans() }}</p>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-xs text-ink-soft">No activity recorded yet.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
