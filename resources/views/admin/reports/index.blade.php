@extends('layouts.admin')

@section('title', 'Reports')
@section('subtitle', 'Sales, best-selling products and customer value · revenue counts confirmed to delivered orders')

@section('actions')
    <a href="{{ route('admin.reports.export', ['report' => 'sales', 'period' => $period]) }}" class="a-btn"><x-icon name="download" size="15" /> Export sales CSV</a>
@endsection

@php
    $chartConfig = [
        'type' => 'line', 'money' => true, 'currency' => setting('currency_symbol', '$'), 'labels' => $chart['labels'],
        'datasets' => [
            ['label' => 'Revenue', 'data' => $chart['revenue'], 'color' => 'brand'],
            ['label' => 'Orders', 'data' => $chart['orders'], 'color' => 'champagne', 'type' => 'bar', 'axis' => 'y1'],
        ],
    ];
@endphp

@section('content')
    <nav class="mb-5 flex flex-wrap gap-1" aria-label="Report period">
        @foreach ($periods as $key => $label)
            <a href="{{ route('admin.reports.index', ['period' => $key]) }}" class="a-tab" @if ($key === $period) aria-current="page" @endif>{{ Str::before($label, ' (') }}</a>
        @endforeach
    </nav>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Revenue" :value="money($summary['revenue'])" icon="dollar" tone="green" :hint="$periods[$period]" />
        <x-admin.stat label="Orders" :value="number_format($summary['orders'])" icon="bag" :hint="$periods[$period]" />
        <x-admin.stat label="Average order value" :value="money($summary['average'])" icon="tag" tone="blue" :hint="$periods[$period]" />
        <x-admin.stat label="Discounts given" :value="money($summary['discount'])" icon="percent" tone="amber" :hint="$periods[$period]" />
    </div>

    <section class="a-card mt-5">
        <div class="a-card-head">
            <div>
                <h2 class="a-card-title">Sales — {{ $periods[$period] }}</h2>
                <p class="text-xs text-ink-soft">Revenue (line) and number of orders (bars)</p>
            </div>
        </div>
        <div class="a-card-body">
            <x-admin.chart label="Sales chart" class="!h-80" :config="$chartConfig" />
        </div>
    </section>

    <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-2">
        <section class="a-card">
            <div class="a-card-head">
                <h2 class="a-card-title">Best-selling products</h2>
                <a href="{{ route('admin.reports.export', 'products') }}" class="a-btn a-btn-sm"><x-icon name="download" size="14" /> CSV</a>
            </div>
            <div class="a-table-wrap">
                <table class="a-table !min-w-0">
                    <thead><tr><th>#</th><th>Product</th><th class="text-right">Units</th><th class="text-right">Revenue</th></tr></thead>
                    <tbody>
                        @forelse ($bestSellers as $i => $row)
                            <tr>
                                <td class="text-ink-faint">{{ $i + 1 }}</td>
                                <td><span class="font-medium">{{ $row->product_name }}</span><span class="block text-xs text-ink-faint">{{ $row->sku }}</span></td>
                                <td class="text-right">{{ (int) $row->units }}</td>
                                <td class="text-right font-medium">{{ money($row->revenue) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-admin.empty icon="box" title="No sales yet" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="a-card">
            <div class="a-card-head">
                <h2 class="a-card-title">Top customers</h2>
                <a href="{{ route('admin.reports.export', 'customers') }}" class="a-btn a-btn-sm"><x-icon name="download" size="14" /> CSV</a>
            </div>
            <div class="a-table-wrap">
                <table class="a-table !min-w-0">
                    <thead><tr><th>#</th><th>Customer</th><th class="text-right">Orders</th><th class="text-right">Total spent</th></tr></thead>
                    <tbody>
                        @forelse ($topCustomers as $i => $customer)
                            <tr>
                                <td class="text-ink-faint">{{ $i + 1 }}</td>
                                <td>
                                    @can('customers.manage')
                                        <a href="{{ route('admin.customers.show', $customer) }}" class="font-medium hover:underline">{{ $customer->name }}</a>
                                    @else
                                        <span class="font-medium">{{ $customer->name }}</span>
                                    @endcan
                                    <span class="block text-xs text-ink-faint">{{ $customer->email }}</span>
                                </td>
                                <td class="text-right">{{ $customer->orders_count }}</td>
                                <td class="text-right font-medium">{{ money($customer->total_spent ?? 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-admin.empty icon="users" title="No customers yet" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- The numbers behind the chart --}}
    <section class="a-card mt-5">
        <div class="a-card-head"><h2 class="a-card-title">Sales by period</h2></div>
        <div class="a-table-wrap max-h-[28rem] overflow-y-auto">
            <table class="a-table">
                <thead class="sticky top-0"><tr><th>Period</th><th class="text-right">Orders</th><th class="text-right">Revenue</th><th class="text-right">Discounts</th><th class="text-right">Average order</th></tr></thead>
                <tbody>
                    @foreach ($sales->reverse() as $row)
                        <tr class="{{ $row['orders'] ? '' : 'text-ink-faint' }}">
                            <td>{{ $row['label'] }} <span class="ml-1 text-xs text-ink-faint">{{ $row['key'] }}</span></td>
                            <td class="text-right">{{ $row['orders'] }}</td>
                            <td class="text-right font-medium">{{ money($row['revenue']) }}</td>
                            <td class="text-right">{{ money($row['discount']) }}</td>
                            <td class="text-right">{{ money($row['average']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
