@extends('layouts.admin')

@section('title', 'Stock history')
@section('subtitle', $product ? 'Movements of “'.$product->name.'”' : 'Every stock movement: sales, restocks, adjustments, cancellations and returns')
@section('back')
    <a href="{{ route('admin.inventory.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Inventory</a>
@endsection

@section('actions')
    @if ($product)
        <a href="{{ route('admin.inventory.history') }}" class="a-btn">Show all products</a>
    @endif
@endsection

@php
    $colors = ['initial' => 'slate', 'restock' => 'green', 'sale' => 'blue', 'adjustment' => 'amber', 'cancellation' => 'violet', 'return' => 'orange'];
@endphp

@section('content')
    <div class="a-card">
        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>Date</th><th>Product</th><th>Type</th><th class="text-right">Change</th><th class="text-right">Before → after</th><th>Reference / note</th><th>By</th></tr></thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="whitespace-nowrap text-ink-soft">{{ $movement->created_at->format('M j, Y') }}<span class="block text-xs text-ink-faint">{{ $movement->created_at->format('H:i') }}</span></td>
                            <td>
                                <a href="{{ route('admin.inventory.history', ['product' => $movement->product_id]) }}" class="font-medium hover:underline">{{ $movement->product?->name ?? 'Deleted product' }}</a>
                                <span class="block text-xs text-ink-faint">{{ $movement->product?->sku }}@if ($movement->variant) · {{ $movement->variant->name }} @endif</span>
                            </td>
                            <td><x-badge :color="$colors[$movement->type->value] ?? 'slate'">{{ $movement->type->label() }}</x-badge></td>
                            <td class="text-right font-semibold {{ $movement->quantity >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                            <td class="whitespace-nowrap text-right text-ink-soft">{{ $movement->stock_before }} → <span class="font-medium text-ink">{{ $movement->stock_after }}</span></td>
                            <td class="max-w-xs text-xs text-ink-soft">
                                @if ($movement->reference_type === \App\Models\Order::class && $movement->reference_id)
                                    @can('orders.manage')
                                        <a href="{{ route('admin.orders.show', $movement->reference_id) }}" class="a-link">Order</a>
                                    @else
                                        Order
                                    @endcan
                                    @if ($movement->note) · @endif
                                @endif
                                {{ $movement->note }}
                            </td>
                            <td class="whitespace-nowrap text-ink-soft">{{ $movement->user?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-admin.empty icon="clock" title="No stock movements yet" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $movements->links('admin.partials.pagination') }}
    </div>
@endsection
