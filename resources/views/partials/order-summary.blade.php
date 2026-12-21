{{-- Stored (snapshot) totals of a placed order --}}
<dl class="space-y-2.5 text-sm">
    <div class="flex justify-between"><dt class="text-espresso-soft">Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
    @if ((float) $order->discount_total > 0)
        <div class="flex justify-between text-sage-deep"><dt>Discount @if ($order->coupon_code)· {{ $order->coupon_code }}@endif</dt><dd>−{{ money($order->discount_total) }}</dd></div>
    @endif
    <div class="flex justify-between"><dt class="text-espresso-soft">Delivery ({{ Str::headline($order->delivery_method) }})</dt><dd>{{ (float) $order->shipping_fee > 0 ? money($order->shipping_fee) : 'Free' }}</dd></div>
    <div class="flex items-baseline justify-between border-t border-line pt-3"><dt class="font-serif text-xl">Total</dt><dd class="font-serif text-2xl">{{ money($order->total) }}</dd></div>
</dl>
