@extends('layouts.admin')

@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentStatus')
@use('App\Enums\PaymentMethod')

@php
    $payment = $order->payment;
    $delivery = app(\App\Services\DeliveryService::class)->methods()[$order->delivery_method] ?? null;

    // What the primary button for each possible next status says.
    $actionLabels = [
        'confirmed' => 'Confirm order', 'processing' => 'Start processing', 'shipped' => 'Mark as shipped',
        'delivered' => $order->status === OrderStatus::ReturnRequested ? 'Decline return (keep delivered)' : 'Mark as delivered',
        'cancelled' => 'Cancel order', 'return_requested' => 'Register return request',
        'returned' => 'Mark as returned', 'refunded' => 'Mark as refunded',
    ];

    $timeline = collect([
        ['Order placed', $order->created_at], ['Confirmed', $order->confirmed_at], ['Processing', $order->processing_at],
        ['Shipped', $order->shipped_at], ['Delivered', $order->delivered_at], ['Cancelled', $order->cancelled_at],
        ['Returned', $order->returned_at], ['Refunded', $order->refunded_at],
    ])->filter(fn ($step) => $step[1])->sortBy(fn ($step) => $step[1])->values();
@endphp

@section('title', 'Order #'.$order->order_number)
@section('subtitle', 'Placed '.$order->created_at->format('F j, Y \a\t H:i').' · '.$order->created_at->diffForHumans())
@section('back')
    <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Orders</a>
@endsection

@section('actions')
    <x-badge :color="$order->status->color()" class="!px-3 !py-1.5 !text-xs">{{ $order->status->label() }}</x-badge>
    <x-badge :color="$order->payment_status->color()" class="!px-3 !py-1.5 !text-xs">{{ $order->payment_status->label() }}</x-badge>
    <button type="button" class="a-btn no-print" onclick="window.print()"><x-icon name="file" size="15" /> Print</button>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            {{-- Items --}}
            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Items</h2></div>
                <div class="a-table-wrap">
                    <table class="a-table">
                        <thead><tr><th>Product</th><th class="text-right">Unit price</th><th class="text-right">Qty</th><th class="text-right">Line total</th></tr></thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $item->image_url }}" alt="" class="a-thumb" loading="lazy">
                                            <div class="min-w-0">
                                                <p class="font-medium">{{ $item->product_name }}</p>
                                                <p class="text-xs text-ink-faint">{{ $item->sku }}@if ($item->variant_name) · {{ $item->variant_name }} @endif</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-right">{{ money($item->unit_price) }}</td>
                                    <td class="text-right">{{ $item->quantity }}</td>
                                    <td class="text-right font-medium">{{ money($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="ml-auto max-w-xs space-y-2 border-t border-line px-5 py-4 text-[0.84rem]">
                    <div class="flex justify-between"><dt class="text-ink-soft">Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
                    @if ((float) $order->discount_total > 0)
                        <div class="flex justify-between"><dt class="text-ink-soft">Discount @if ($order->coupon_code)<span class="ml-1 rounded bg-stone-100 px-1.5 py-0.5 font-mono text-[0.68rem]">{{ $order->coupon_code }}</span>@endif</dt><dd class="text-emerald-700">−{{ money($order->discount_total) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-ink-soft">Delivery{{ $delivery ? ' · '.$delivery['label'] : '' }}</dt><dd>{{ (float) $order->shipping_fee > 0 ? money($order->shipping_fee) : 'Free' }}</dd></div>
                    <div class="flex justify-between border-t border-line pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ money($order->total) }}</dd></div>
                </dl>
            </section>

            {{-- Payment --}}
            <section class="a-card">
                <div class="a-card-head">
                    <h2 class="a-card-title">Payment</h2>
                    <x-badge :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</x-badge>
                </div>
                <div class="a-card-body">
                    @if ($payment)
                        <dl class="a-dl grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <div><dt>Method</dt><dd>{{ $payment->method->label() }}</dd></div>
                            <div><dt>Amount</dt><dd class="font-medium">{{ money($payment->amount) }}</dd></div>
                            <div><dt>Reference</dt><dd class="break-all">{{ $payment->transaction_reference ?: '—' }}</dd></div>
                            <div><dt>Paid at</dt><dd>{{ $payment->paid_at?->format('M j, Y H:i') ?? '—' }}</dd></div>
                            @if ($payment->verified_at)
                                <div class="col-span-2"><dt>Verified by</dt><dd>{{ $payment->verifier?->name ?? 'Deleted user' }} · {{ $payment->verified_at->format('M j, Y H:i') }}</dd></div>
                            @endif
                            @if ($payment->refunded_at)
                                <div><dt>Refunded at</dt><dd>{{ $payment->refunded_at->format('M j, Y H:i') }}</dd></div>
                            @endif
                            @if ($payment->note)
                                <div class="col-span-2 sm:col-span-4"><dt>Note</dt><dd>{{ $payment->note }}</dd></div>
                            @endif
                        </dl>

                        @if ($payment->proof_path)
                            <a href="{{ route('admin.orders.payment.proof', $order->id) }}" target="_blank" rel="noopener" class="a-btn no-print mt-4"><x-icon name="download" size="15" /> View payment slip</a>
                        @endif

                        {{-- Payment actions: money is only ever marked as received by a staff member. --}}
                        @if ($order->status->holdsStock())
                            @if ($payment->method === PaymentMethod::BankTransfer && $payment->status === PaymentStatus::AwaitingVerification)
                                <div class="no-print mt-5 grid grid-cols-1 gap-4 border-t border-line pt-5 md:grid-cols-2">
                                    <form method="POST" action="{{ route('admin.orders.payment.verify', $order->id) }}" data-confirm="Confirm that {{ money($payment->amount) }} has arrived in the bank account?">
                                        @csrf
                                        <p class="mb-2 text-xs text-ink-soft">Check your bank statement first — only confirm when the transfer of <strong>{{ money($payment->amount) }}</strong> has really arrived.</p>
                                        <button type="submit" class="a-btn a-btn-primary"><x-icon name="check" size="15" /> Confirm payment received</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.orders.payment.reject', $order->id) }}" class="space-y-2">
                                        @csrf
                                        <x-admin.field name="reason" label="Reject the slip" maxlength="300" required placeholder="Reason shown to the customer" />
                                        <button type="submit" class="a-btn a-btn-danger">Reject slip</button>
                                    </form>
                                </div>
                            @elseif ($payment->method === PaymentMethod::BankTransfer && in_array($payment->status, [PaymentStatus::Unpaid, PaymentStatus::Failed], true))
                                <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900">Waiting for the customer to upload a bank transfer slip. The payment cannot be confirmed before that.</p>
                            @elseif ($payment->method === PaymentMethod::CashOnDelivery && $payment->status === PaymentStatus::Unpaid)
                                <form method="POST" action="{{ route('admin.orders.payment.verify', $order->id) }}" class="no-print mt-5 border-t border-line pt-5" data-confirm="Confirm that {{ money($payment->amount) }} in cash has been collected?">
                                    @csrf
                                    <p class="mb-2 text-xs text-ink-soft">Use this once the courier has handed over the cash for this order.</p>
                                    <button type="submit" class="a-btn a-btn-primary"><x-icon name="dollar" size="15" /> Mark cash as received</button>
                                </form>
                            @endif
                        @endif
                    @else
                        <p class="text-ink-soft">No payment record.</p>
                    @endif
                </div>
            </section>

            @if ($order->return_reason)
                <section class="a-card border-orange-200">
                    <div class="a-card-head"><h2 class="a-card-title">Return request</h2></div>
                    <p class="a-card-body">{{ $order->return_reason }}</p>
                </section>
            @endif
        </div>

        <div class="space-y-5">
            {{-- Status workflow --}}
            <section class="a-card no-print">
                <div class="a-card-head"><h2 class="a-card-title">Update status</h2></div>
                <div class="a-card-body">
                    @if (count($nextStatuses))
                        <form method="POST" action="{{ route('admin.orders.status', $order->id) }}" class="space-y-4" x-data="{ status: @js(old('status', $nextStatuses[0]->value)) }">
                            @csrf @method('PATCH')
                            <fieldset class="space-y-2">
                                <legend class="a-label">Next step</legend>
                                @foreach ($nextStatuses as $next)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-line px-3 py-2.5 transition has-[:checked]:border-accent has-[:checked]:bg-accent-soft">
                                        <input type="radio" name="status" value="{{ $next->value }}" x-model="status" class="accent-brand">
                                        <span class="text-[0.84rem] font-medium">{{ $actionLabels[$next->value] ?? $next->label() }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                            <div x-show="status === 'shipped'" x-cloak>
                                <x-admin.field name="tracking_number" label="Tracking number" :value="$order->tracking_number" maxlength="80" hint="Shown to the customer on their order page." />
                            </div>
                            <x-admin.field name="note" type="textarea" rows="2" label="Note (optional)" maxlength="500" hint="Saved in the activity log." />
                            <p class="rounded-lg bg-stone-50 px-3 py-2 text-xs text-ink-soft" x-show="['cancelled', 'returned'].includes(status)" x-cloak>The items of this order go back into stock.</p>
                            <p class="rounded-lg bg-stone-50 px-3 py-2 text-xs text-ink-soft" x-show="status === 'refunded'" x-cloak>Only use this after the money has been sent back to the customer.</p>
                            <button type="submit" class="a-btn a-btn-primary w-full">Update order</button>
                        </form>
                    @else
                        <p class="text-[0.84rem] text-ink-soft">This order is <strong>{{ Str::lower($order->status->label()) }}</strong> — no further steps are possible.</p>
                    @endif
                </div>
            </section>

            {{-- Timeline --}}
            <section class="a-card">
                <div class="a-card-head"><h2 class="a-card-title">Timeline</h2></div>
                <ol class="a-card-body space-y-4">
                    @foreach ($timeline as [$label, $time])
                        <li class="flex gap-3">
                            <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $loop->last ? 'bg-accent ring-4 ring-accent-soft' : 'bg-stone-300' }}"></span>
                            <span>
                                <span class="block text-[0.84rem] font-medium">{{ $label }}</span>
                                <span class="block text-xs text-ink-faint">{{ $time->format('M j, Y · H:i') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
                @if ($order->tracking_number)
                    <p class="border-t border-line px-5 py-3 text-xs text-ink-soft">Tracking number: <span class="font-mono font-medium text-ink">{{ $order->tracking_number }}</span></p>
                @endif
            </section>

            {{-- Customer --}}
            <section class="a-card">
                <div class="a-card-head">
                    <h2 class="a-card-title">Customer</h2>
                    @if ($order->user && auth()->user()->can('customers.manage') && ! $order->user->isStaffMember())
                        <a href="{{ route('admin.customers.show', $order->user) }}" class="text-xs font-medium text-accent hover:underline">Profile</a>
                    @endif
                </div>
                <dl class="a-dl a-card-body space-y-3">
                    <div><dt>Name</dt><dd>{{ $order->customer_name }}</dd></div>
                    <div><dt>E-mail</dt><dd><a href="mailto:{{ $order->customer_email }}" class="a-link break-all">{{ $order->customer_email }}</a></dd></div>
                    <div><dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->customer_phone) }}" class="a-link">{{ $order->customer_phone }}</a></dd></div>
                    <div><dt>Ship to</dt><dd>{{ $order->shipping_address }}</dd></div>
                    <div><dt>Delivery</dt><dd>{{ $delivery['label'] ?? Str::headline($order->delivery_method) }}</dd></div>
                    @if ($order->customer_note)
                        <div><dt>Customer note</dt><dd class="rounded-lg bg-amber-50 px-3 py-2 text-amber-900">{{ $order->customer_note }}</dd></div>
                    @endif
                </dl>
            </section>
        </div>
    </div>
@endsection
