<?php

namespace App\Http\Requests\Storefront;

use App\Enums\PaymentMethod;
use App\Services\CheckoutService;
use App\Services\DeliveryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Note what is NOT here: prices, totals, discounts. Those are always
     * computed on the server by CheckoutService.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $paymentMethods = array_map(
            fn (PaymentMethod $method) => $method->value,
            app(CheckoutService::class)->enabledPaymentMethods()
        );

        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:190'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'shipping_line1' => ['required', 'string', 'max:190'],
            'shipping_line2' => ['nullable', 'string', 'max:190'],
            'shipping_city' => ['required', 'string', 'max:100'],
            'shipping_state' => ['nullable', 'string', 'max:100'],
            'shipping_postal_code' => ['nullable', 'string', 'max:20'],
            'shipping_country' => ['required', 'string', 'max:100'],
            'delivery_method' => ['required', Rule::in(array_keys(app(DeliveryService::class)->methods()))],
            'payment_method' => ['required', Rule::in($paymentMethods)],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'save_address' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'full name',
            'customer_email' => 'e-mail',
            'customer_phone' => 'phone number',
            'shipping_line1' => 'address',
            'shipping_city' => 'city',
            'shipping_country' => 'country',
        ];
    }

    public function messages(): array
    {
        return ['customer_phone.regex' => __('Please enter a valid phone number.')];
    }
}
