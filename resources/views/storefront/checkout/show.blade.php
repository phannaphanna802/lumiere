@extends('layouts.storefront')

@section('title', __('Checkout'))
@section('hide_newsletter', true)

@php
    $user = auth()->user();
    $default = $addresses->first();
    $selectedPayment = old('payment_method', $paymentMethods[0]->value ?? null);
    $addressBook = $addresses->map(fn ($a) => [
        'id' => $a->id, 'recipient_name' => $a->recipient_name, 'phone' => $a->phone, 'line1' => $a->line1, 'line2' => $a->line2,
        'city' => $a->city, 'state' => $a->state, 'postal_code' => $a->postal_code, 'country' => $a->country,
    ])->values();
@endphp

@section('content')
    <section class="shell pb-24 pt-10 lg:pb-32 lg:pt-14" x-data="checkout(@js($selectedDelivery), @js($selectedPayment))">
        <nav class="text-xs uppercase tracking-[0.2em] text-espresso-soft" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('cart.index') }}" class="hover:text-espresso">{{ __('Bag') }}</a> <span class="mx-2">/</span> <span class="text-espresso">{{ __('Checkout') }}</span>
        </nav>
        <h1 class="display mt-5" data-split>{{ __('Checkout') }}</h1>

        @if ($errors->any())
            <div class="mt-8 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800" role="alert">
                <p class="font-medium">{{ __('Please check the highlighted fields.') }}</p>
            </div>
        @endif

        <div class="mt-10 grid gap-12 lg:grid-cols-[1fr_26rem] lg:gap-16">
            <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}" class="space-y-12"
                x-data="{
                    book: @js($addressBook),
                    fill(id) {
                        const a = this.book.find((row) => row.id === Number(id));
                        if (!a) return;
                        const set = (name, value) => { const el = this.$root.querySelector(`[name='${name}']`); if (el) el.value = value ?? ''; };
                        set('customer_name', a.recipient_name); set('customer_phone', a.phone);
                        set('shipping_line1', a.line1); set('shipping_line2', a.line2); set('shipping_city', a.city);
                        set('shipping_state', a.state); set('shipping_postal_code', a.postal_code); set('shipping_country', a.country);
                    },
                }">
                @csrf

                {{-- 1. customer --}}
                <fieldset>
                    <legend class="flex items-center gap-4 font-serif text-3xl"><span class="grid size-9 place-items-center rounded-full bg-espresso font-sans text-sm text-ivory">1</span> {{ __('Contact information') }}</legend>
                    <div class="mt-7 grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2"><x-form.input name="customer_name" label="Full name" :value="$default?->recipient_name ?? $user->name" required autocomplete="name" maxlength="120" /></div>
                        <x-form.input name="customer_email" type="email" label="E-mail" :value="$user->email" required autocomplete="email" maxlength="190" />
                        <x-form.input name="customer_phone" type="tel" label="Phone number" :value="$default?->phone ?? $profile?->phone" required autocomplete="tel" maxlength="30" />
                    </div>
                </fieldset>

                {{-- 2. shipping address --}}
                <fieldset>
                    <legend class="flex items-center gap-4 font-serif text-3xl"><span class="grid size-9 place-items-center rounded-full bg-espresso font-sans text-sm text-ivory">2</span> {{ __('Shipping address') }}</legend>

                    @if ($addresses->isNotEmpty())
                        <div class="mt-7">
                            <label for="saved-address" class="field-label">{{ __('Use a saved address') }}</label>
                            <select id="saved-address" class="field" @change="fill($event.target.value)">
                                @foreach ($addresses as $address)
                                    <option value="{{ $address->id }}">{{ $address->label }} — {{ $address->one_line }}</option>
                                @endforeach
                                <option value="">{{ __('Enter a new address') }}</option>
                            </select>
                        </div>
                    @endif

                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2"><x-form.input name="shipping_line1" label="Address" :value="$default?->line1" required autocomplete="address-line1" maxlength="190" /></div>
                        <div class="sm:col-span-2"><x-form.input name="shipping_line2" label="Apartment, floor, landmark (optional)" :value="$default?->line2" autocomplete="address-line2" maxlength="190" /></div>
                        <x-form.input name="shipping_city" label="City" :value="$default?->city" required autocomplete="address-level2" maxlength="100" />
                        <x-form.input name="shipping_state" label="State / province (optional)" :value="$default?->state" autocomplete="address-level1" maxlength="100" />
                        <x-form.input name="shipping_postal_code" label="Postal code (optional)" :value="$default?->postal_code" autocomplete="postal-code" maxlength="20" />
                        <x-form.input name="shipping_country" label="Country" :value="$default?->country" required autocomplete="country-name" maxlength="100" />
                    </div>
                    <label class="mt-5 flex min-h-11 items-center gap-3 text-sm">
                        <input type="hidden" name="save_address" value="0">
                        <input type="checkbox" name="save_address" value="1" class="check" @checked(old('save_address', $addresses->isEmpty()))> {{ __('Save this address to my account') }}
                    </label>
                </fieldset>

                {{-- 3. delivery --}}
                <fieldset>
                    <legend class="flex items-center gap-4 font-serif text-3xl"><span class="grid size-9 place-items-center rounded-full bg-espresso font-sans text-sm text-ivory">3</span> {{ __('Delivery method') }}</legend>
                    <div class="mt-7 grid gap-3">
                        @foreach ($deliveryMethods as $key => $method)
                            <label class="flex cursor-pointer items-center gap-4 rounded-2xl border bg-white p-5 transition" :class="delivery === '{{ $key }}' ? 'border-espresso shadow-soft' : 'border-line'">
                                <input type="radio" name="delivery_method" value="{{ $key }}" x-model="delivery" class="check !rounded-full" @checked($selectedDelivery === $key)>
                                <span class="flex-1">
                                    <span class="block font-medium">{{ __($method['label']) }}</span>
                                    <span class="block text-sm text-espresso-soft">{{ $method['eta'] }}</span>
                                </span>
                                <span class="text-sm">{{ $summaries[$key]->shippingCents > 0 ? money($summaries[$key]->shipping()) : __('Free') }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('delivery_method') <p class="field-error">{{ $message }}</p> @enderror
                </fieldset>

                {{-- 4. payment --}}
                <fieldset>
                    <legend class="flex items-center gap-4 font-serif text-3xl"><span class="grid size-9 place-items-center rounded-full bg-espresso font-sans text-sm text-ivory">4</span> {{ __('Payment method') }}</legend>
                    @if (empty($paymentMethods))
                        <p class="mt-7 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">{{ __('No payment method is available at the moment. Please contact us.') }}</p>
                    @endif
                    <div class="mt-7 grid gap-3">
                        @foreach ($paymentMethods as $method)
                            <label class="cursor-pointer rounded-2xl border bg-white p-5 transition" :class="payment === '{{ $method->value }}' ? 'border-espresso shadow-soft' : 'border-line'">
                                <span class="flex items-center gap-4">
                                    <input type="radio" name="payment_method" value="{{ $method->value }}" x-model="payment" class="check !rounded-full" @checked($selectedPayment === $method->value)>
                                    <span class="flex-1">
                                        <span class="block font-medium">{{ __($method->label()) }}</span>
                                        <span class="block text-sm text-espresso-soft">{{ __($method->description()) }}</span>
                                    </span>
                                    <x-icon :name="$method->value === 'cod' ? 'dollar' : 'card'" class="text-champagne-deep" />
                                </span>
                                @if ($method->value === 'bank_transfer')
                                    <span x-show="payment === 'bank_transfer'" @if ($selectedPayment !== 'bank_transfer') x-cloak @endif class="mt-4 block rounded-xl bg-ivory p-4 text-sm leading-relaxed text-espresso-soft">
                                        {{ __('After placing the order you will see our bank details') }} ({{ setting('bank_name') }}) {{ __('and can upload your payment slip. The order is confirmed once our team has verified the transfer.') }}
                                    </span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                    @error('payment_method') <p class="field-error">{{ $message }}</p> @enderror
                </fieldset>

                <x-form.textarea name="customer_note" label="Order note (optional)" rows="3" maxlength="1000" placeholder="Delivery instructions, gift message…" />
            </form>

            {{-- order summary --}}
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="card">
                    <h2 class="font-serif text-3xl">{{ __('Order summary') }}</h2>
                    <ul class="mt-6 divide-y divide-line">
                        @foreach ($summary->items as $item)
                            <li class="flex gap-4 py-4 first:pt-0">
                                <span class="relative size-16 shrink-0">
                                    <img src="{{ $item->product->image_url }}" alt="" class="size-full rounded-xl object-cover" width="64" height="64">
                                    <span class="absolute -right-2 -top-2 grid size-5 place-items-center rounded-full bg-espresso text-[0.62rem] text-ivory">{{ $item->quantity }}</span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-serif text-lg leading-tight">{{ $item->product->name }}</span>
                                    @if ($item->variant) <span class="block text-xs text-espresso-soft">{{ $item->variant->name }}</span> @endif
                                </span>
                                <span class="text-sm">{{ money($item->lineTotalCents() / 100) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4 border-t border-line pt-6">@include('partials.coupon-form')</div>

                    {{-- One block per delivery method, each calculated by the server. --}}
                    @foreach ($summaries as $key => $deliverySummary)
                        <div class="mt-6 border-t border-line pt-6" x-show="delivery === '{{ $key }}'" @if ($key !== $selectedDelivery) x-cloak @endif>
                            @include('partials.order-totals', ['summary' => $deliverySummary])
                        </div>
                    @endforeach

                    <button type="submit" form="checkout-form" class="btn btn-primary btn-block mt-7" @disabled(empty($paymentMethods))>{{ __('Place order') }}</button>
                    <p class="mt-4 text-center text-xs leading-relaxed text-espresso-soft">{{ __('By placing your order you agree to our') }} <a class="underline underline-offset-4" href="{{ route('pages.show', 'terms-and-conditions') }}">{{ __('terms') }}</a> {{ __('and') }} <a class="underline underline-offset-4" href="{{ route('pages.show', 'return-policy') }}">{{ __('return policy') }}</a>.</p>
                </div>
            </aside>
        </div>
    </section>
@endsection
