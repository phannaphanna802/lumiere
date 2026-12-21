@extends('layouts.admin')

@section('title', 'Coupons')
@section('subtitle', 'Discount codes customers can apply in the cart and at checkout')

@section('actions')
    <a href="{{ route('admin.coupons.create') }}" class="a-btn a-btn-primary"><x-icon name="plus" size="15" /> New coupon</a>
@endsection

@section('content')
    <div class="a-card">
        <div class="a-table-wrap">
            <table class="a-table">
                <thead><tr><th>Code</th><th>Discount</th><th>Minimum order</th><th>Usage</th><th>Valid</th><th>Status</th><th class="w-20"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td>
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="rounded-md bg-stone-100 px-2 py-1 font-mono text-xs font-semibold tracking-wide hover:bg-accent-soft">{{ $coupon->code }}</a>
                                <p class="mt-1 max-w-xs truncate text-xs text-ink-faint">{{ $coupon->description }}</p>
                            </td>
                            <td class="font-medium">
                                {{ $coupon->value_label }}
                                @if ($coupon->max_discount_amount)
                                    <span class="block text-xs font-normal text-ink-faint">max {{ money($coupon->max_discount_amount) }}</span>
                                @endif
                            </td>
                            <td>{{ (float) $coupon->min_order_amount > 0 ? money($coupon->min_order_amount) : '—' }}</td>
                            <td>
                                {{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}
                                <span class="block text-xs text-ink-faint">{{ $coupon->usage_limit_per_user }}× per customer</span>
                            </td>
                            <td class="whitespace-nowrap text-xs">
                                {{ $coupon->starts_at?->format('M j, Y') ?? 'Now' }} →<br>{{ $coupon->expires_at?->format('M j, Y') ?? 'No expiry' }}
                            </td>
                            <td>
                                @if (! $coupon->is_active)
                                    <x-badge color="slate">Disabled</x-badge>
                                @elseif ($coupon->is_expired)
                                    <x-badge color="red">Expired</x-badge>
                                @elseif ($coupon->starts_at?->isFuture())
                                    <x-badge color="blue">Scheduled</x-badge>
                                @elseif ($coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit)
                                    <x-badge color="amber">Used up</x-badge>
                                @else
                                    <x-badge color="green">Active</x-badge>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.coupons.edit', $coupon) }}" class="a-icon-btn" title="Edit" aria-label="Edit {{ $coupon->code }}"><x-icon name="edit" size="16" /></a>
                                    <x-admin.delete :action="route('admin.coupons.destroy', $coupon)" confirm="Delete the coupon {{ $coupon->code }}?" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-admin.empty icon="percent" title="No coupons yet">Create a percentage or fixed-amount discount code.</x-admin.empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $coupons->links('admin.partials.pagination') }}
    </div>
@endsection
