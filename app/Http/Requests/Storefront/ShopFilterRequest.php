<?php

namespace App\Http\Requests\Storefront;

use App\Repositories\ProductRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShopFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'max:140', 'alpha_dash'],
            'skin_type' => ['nullable', 'string', 'max:100', 'alpha_dash'],
            'concern' => ['nullable', 'string', 'max:100', 'alpha_dash'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'sale' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(array_keys(ProductRepository::SORTS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** Invalid filters simply reset the shop page instead of showing an error page. */
    protected function getRedirectUrl(): string
    {
        return route('shop.index');
    }
}
