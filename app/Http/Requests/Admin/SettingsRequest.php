<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.manage');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $money = ['numeric', 'min:0', 'max:99999.99', 'decimal:0,2'];

        return [
            // Store information
            'store_name' => ['required', 'string', 'max:80'],
            'store_tagline' => ['nullable', 'string', 'max:160'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],

            // Currency
            'currency_code' => ['required', 'string', 'size:3', 'alpha'],
            'currency_symbol' => ['required', 'string', 'max:5'],

            // Delivery
            'delivery_standard_fee' => ['required', ...$money],
            'delivery_standard_eta' => ['required', 'string', 'max:60'],
            'delivery_express_fee' => ['required', ...$money],
            'delivery_express_eta' => ['required', 'string', 'max:60'],
            'free_shipping_threshold' => ['required', ...$money],
            'return_window_days' => ['required', 'integer', 'min:0', 'max:365'],

            // Payment methods
            'payment_cod_enabled' => ['nullable', 'boolean'],
            'payment_bank_transfer_enabled' => ['nullable', 'boolean'],
            'bank_name' => ['nullable', 'required_if_accepted:payment_bank_transfer_enabled', 'string', 'max:120'],
            'bank_account_name' => ['nullable', 'required_if_accepted:payment_bank_transfer_enabled', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'required_if_accepted:payment_bank_transfer_enabled', 'string', 'max:60'],
            'bank_instructions' => ['nullable', 'string', 'max:500'],

            // E-mail
            'mail_from_name' => ['required', 'string', 'max:80'],
            'mail_from_address' => ['required', 'email', 'max:190'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (! $this->boolean('payment_cod_enabled') && ! $this->boolean('payment_bank_transfer_enabled')) {
                $validator->errors()->add('payment_cod_enabled', 'At least one payment method must stay enabled.');
            }
        });
    }
}
