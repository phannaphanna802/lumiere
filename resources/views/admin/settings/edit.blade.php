@extends('layouts.admin')

@section('title', 'Settings')
@section('subtitle', 'Store information, currency, delivery, payment methods and e-mail')

@section('actions')
    <a href="{{ route('admin.account') }}" class="a-btn"><x-icon name="lock" size="15" /> Change my password</a>
    <button type="submit" form="settings-form" class="a-btn a-btn-primary">Save settings</button>
@endsection

@section('content')
    <form id="settings-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}" class="grid max-w-5xl grid-cols-1 gap-5">
        @csrf @method('PUT')

        <section class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">Store information</h2></div>
            <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-admin.field name="store_name" label="Store name" :value="setting('store_name')" required maxlength="80" hint="Used for the logo wordmark, page titles and e-mails." />
                <x-admin.field name="store_tagline" label="Tagline" :value="setting('store_tagline')" maxlength="160" />
                <div x-data="imagePreview(@js(setting('store_logo') ? [media_url(setting('store_logo'))] : []))">
                    <x-admin.field name="logo" type="file" label="Logo" accept="image/jpeg,image/png,image/webp" @change="pick($event)"
                                   hint="Optional. JPG, PNG or WebP, max 1 MB. Without a logo the store name is set in the display typeface." />
                    <template x-for="url in previews" :key="url">
                        <img :src="url" alt="Logo preview" class="mt-3 h-12 w-auto rounded border border-line bg-white p-1">
                    </template>
                    @if (setting('store_logo'))
                        <label class="mt-3 flex items-center gap-2.5 text-[0.82rem]">
                            <input type="checkbox" name="remove_logo" value="1" class="a-check"> Remove the current logo
                        </label>
                    @endif
                </div>
            </div>
        </section>

        <section class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">Currency</h2></div>
            <div class="a-card-body grid grid-cols-2 gap-4 sm:grid-cols-4">
                <x-admin.field name="currency_code" label="Currency code" :value="setting('currency_code', 'USD')" required maxlength="3" class="uppercase" hint="ISO code, e.g. USD." />
                <x-admin.field name="currency_symbol" label="Symbol" :value="setting('currency_symbol', '$')" required maxlength="5" />
            </div>
        </section>

        <section class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">Delivery &amp; returns</h2></div>
            <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-admin.field name="delivery_standard_fee" type="number" step="0.01" min="0" label="Standard delivery fee" :value="setting('delivery_standard_fee')" required />
                <x-admin.field name="delivery_standard_eta" label="Standard delivery time" :value="setting('delivery_standard_eta')" required maxlength="60" placeholder="2–4 business days" />
                <x-admin.field name="delivery_express_fee" type="number" step="0.01" min="0" label="Express delivery fee" :value="setting('delivery_express_fee')" required />
                <x-admin.field name="delivery_express_eta" label="Express delivery time" :value="setting('delivery_express_eta')" required maxlength="60" placeholder="Next business day" />
                <x-admin.field name="free_shipping_threshold" type="number" step="0.01" min="0" label="Free standard delivery from" :value="setting('free_shipping_threshold')" required hint="Order subtotal after discounts. 0 = never free." />
                <x-admin.field name="return_window_days" type="number" step="1" min="0" max="365" label="Return window (days)" :value="setting('return_window_days')" required hint="How long after delivery a customer can request a return. 0 = no returns." />
            </div>
        </section>

        <section class="a-card" x-data="{ bank: @js((bool) old('payment_bank_transfer_enabled', setting('payment_bank_transfer_enabled'))) }">
            <div class="a-card-head"><h2 class="a-card-title">Payment methods</h2></div>
            <div class="a-card-body space-y-5">
                <x-admin.toggle name="payment_cod_enabled" label="Cash on Delivery" :checked="setting('payment_cod_enabled')" hint="The customer pays the courier. Staff mark the payment as received afterwards." />
                <x-admin.toggle name="payment_bank_transfer_enabled" label="Manual bank transfer" :checked="setting('payment_bank_transfer_enabled')" x-model="bank"
                                hint="The customer transfers the money and uploads a slip. Staff verify it before the payment counts as paid." />

                <div class="grid grid-cols-1 gap-4 rounded-lg border border-line bg-stone-50/60 p-4 sm:grid-cols-2" x-show="bank" x-cloak>
                    <x-admin.field name="bank_name" label="Bank name" :value="setting('bank_name')" maxlength="120" />
                    <x-admin.field name="bank_account_name" label="Account holder" :value="setting('bank_account_name')" maxlength="120" />
                    <x-admin.field name="bank_account_number" label="Account number" :value="setting('bank_account_number')" maxlength="60" />
                    <div class="sm:col-span-2">
                        <x-admin.field name="bank_instructions" type="textarea" rows="2" label="Instructions for the customer" :value="setting('bank_instructions')" maxlength="500" />
                    </div>
                </div>

                <p class="flex items-start gap-2 rounded-lg bg-stone-50 px-3 py-2.5 text-xs text-ink-soft">
                    <x-icon name="info" size="14" class="mt-0.5" />
                    Online card payments are prepared in the code (App\Contracts\PaymentGateway) but no gateway is connected. A payment is never marked as paid without verification.
                </p>
            </div>
        </section>

        <section class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">E-mail sender</h2></div>
            <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-admin.field name="mail_from_name" label="Sender name" :value="setting('mail_from_name')" required maxlength="80" />
                <x-admin.field name="mail_from_address" type="email" label="Sender e-mail" :value="setting('mail_from_address')" required maxlength="190" />
                <p class="text-xs text-ink-soft sm:col-span-2">The mail server itself (SMTP host, user, password) is configured in the <code class="rounded bg-stone-100 px-1">.env</code> file — currently <strong>{{ config('mail.default') }}</strong>.</p>
            </div>
        </section>

        <div><button type="submit" class="a-btn a-btn-primary">Save settings</button></div>
    </form>
@endsection
