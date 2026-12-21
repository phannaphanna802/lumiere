<form method="POST" action="{{ route('account.orders.payment-proof', $order) }}" enctype="multipart/form-data" class="mt-6 grid gap-5 sm:grid-cols-2">
    @csrf
    <x-form.input name="transaction_reference" label="Transfer reference / transaction ID" required maxlength="120" />
    <x-form.input name="proof" type="file" label="Payment slip" required accept=".jpg,.jpeg,.png,.webp,.pdf"
        hint="JPG, PNG, WEBP or PDF · max {{ round(config('shop.uploads.proof_max_kb') / 1024) }} MB" class="!py-2.5 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-cream file:px-4 file:py-1.5 file:text-xs" />
    <div class="sm:col-span-2"><button type="submit" class="btn btn-primary btn-sm">{{ __('Submit payment slip') }}</button></div>
</form>
