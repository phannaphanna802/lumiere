<dl class="grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
    <div><dt class="text-xs uppercase tracking-[0.18em] text-espresso-soft">{{ __('Bank') }}</dt><dd class="mt-1 font-medium">{{ setting('bank_name') }}</dd></div>
    <div><dt class="text-xs uppercase tracking-[0.18em] text-espresso-soft">{{ __('Account name') }}</dt><dd class="mt-1 font-medium">{{ setting('bank_account_name') }}</dd></div>
    <div><dt class="text-xs uppercase tracking-[0.18em] text-espresso-soft">{{ __('Account number') }}</dt><dd class="mt-1 font-medium">{{ setting('bank_account_number') }}</dd></div>
    <div><dt class="text-xs uppercase tracking-[0.18em] text-espresso-soft">{{ __('Amount · reference') }}</dt><dd class="mt-1 font-medium">{{ money($order->total) }} · {{ $order->order_number }}</dd></div>
</dl>
@if (setting('bank_instructions'))
    <p class="mt-4 text-sm leading-relaxed text-espresso-soft">{{ setting('bank_instructions') }}</p>
@endif
