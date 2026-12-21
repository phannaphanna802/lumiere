@extends('layouts.admin')

@section('title', 'Customers')
@section('subtitle', $customers->total().' registered '.Str::plural('customer', $customers->total()))

@section('actions')
    @can('reports.view')
        <a href="{{ route('admin.reports.export', 'customers') }}" class="a-btn"><x-icon name="download" size="15" /> Export CSV</a>
    @endcan
@endsection

@section('content')
    <div class="a-card">
        <form method="GET" action="{{ route('admin.customers.index') }}" class="grid grid-cols-1 gap-3 border-b border-line p-4 sm:grid-cols-[1fr_11rem_auto]">
            <x-admin.field name="q" type="search" :value="$filters['q'] ?? ''" placeholder="Search by name or e-mail…" aria-label="Search customers" />
            <x-admin.field name="status" :options="['active' => 'Active', 'inactive' => 'Deactivated']" :value="$filters['status'] ?? ''" placeholder="Any status" aria-label="Status" />
            <div class="flex gap-2">
                <button type="submit" class="a-btn"><x-icon name="filter" size="15" /> Filter</button>
                @if (array_filter($filters))
                    <a href="{{ route('admin.customers.index') }}" class="a-btn a-btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>Customer</th><th>Registered</th><th class="text-right">Orders</th><th class="text-right">Total spent</th><th>Status</th><th class="w-12"><span class="sr-only">Open</span></th></tr></thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-accent-soft text-xs font-semibold text-brand">{{ $customer->initials }}</span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.customers.show', $customer) }}" class="font-medium hover:underline">{{ $customer->name }}</a>
                                        <p class="truncate text-xs text-ink-faint">{{ $customer->email }}@if (! $customer->email_verified_at) · unverified @endif</p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-ink-soft">{{ $customer->created_at->format('M j, Y') }}</td>
                            <td class="text-right">{{ $customer->orders_count }}</td>
                            <td class="text-right font-medium">{{ money($customer->total_spent ?? 0) }}</td>
                            <td><x-badge :color="$customer->is_active ? 'green' : 'red'">{{ $customer->is_active ? 'Active' : 'Deactivated' }}</x-badge></td>
                            <td><a href="{{ route('admin.customers.show', $customer) }}" class="a-icon-btn" aria-label="Open {{ $customer->name }}"><x-icon name="chevron-right" size="16" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-admin.empty icon="users" title="No customers found" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $customers->links('admin.partials.pagination') }}
    </div>
@endsection
