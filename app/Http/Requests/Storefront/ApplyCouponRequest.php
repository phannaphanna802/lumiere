<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class ApplyCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/']];
    }

    public function messages(): array
    {
        return ['code.regex' => __('A coupon code may only contain letters, numbers, dashes and underscores.')];
    }
}
