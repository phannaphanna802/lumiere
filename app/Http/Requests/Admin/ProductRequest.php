<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use App\Models\ProductVariant;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('products.manage');
    }

    protected function prepareForValidation(): void
    {
        // Drop empty repeater rows so they are not validated.
        $variants = collect($this->input('variants', []))
            ->filter(fn ($row) => is_array($row) && (filled($row['name'] ?? null) || filled($row['sku'] ?? null)))
            ->values()->all();

        $this->merge(['variants' => $variants]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $productId = $this->route('product')?->id;
        $money = ['numeric', 'min:0.01', 'max:99999999.99', 'decimal:0,2'];

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', 'alpha_dash', Rule::unique('products', 'slug')->ignore($productId)],
            'sku' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('products', 'sku')->ignore($productId)],
            'size_label' => ['nullable', 'string', 'max:40'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:10000'],
            'benefits' => ['nullable', 'string', 'max:3000'],
            'usage_instructions' => ['nullable', 'string', 'max:5000'],
            'ingredients_list' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', ...$money],
            'sale_price' => ['nullable', ...$money, 'lt:price'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'is_featured' => ['nullable', 'boolean'],
            'model_type' => ['nullable', Rule::in(array_keys(config('shop.model_types')))],
            'model_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:300'],

            'ingredients' => ['nullable', 'array'],
            'ingredients.*' => ['integer', 'exists:ingredients,id'],
            'skin_types' => ['nullable', 'array'],
            'skin_types.*' => ['integer', 'exists:skin_types,id'],
            'concerns' => ['nullable', 'array'],
            'concerns.*' => ['integer', 'exists:concerns,id'],

            // Secure uploads: real image check, whitelist of types, size limit, max 8 files.
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:'.config('shop.uploads.image_mimes'), 'max:'.config('shop.uploads.image_max_kb')],

            'variants' => ['nullable', 'array', 'max:20'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['required', 'string', 'max:80'],
            'variants.*.sku' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/', 'distinct', $this->uniqueVariantSku()],
            'variants.*.price' => ['required', ...$money],
            'variants.*.sale_price' => ['nullable', ...$money],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.is_active' => ['nullable', 'boolean'],
        ];
    }

    /** A variant SKU must be unique, ignoring the variant row being edited. */
    protected function uniqueVariantSku(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $index = explode('.', $attribute)[1];
            $ownId = $this->input("variants.{$index}.id");

            $exists = ProductVariant::query()->where('sku', $value)
                ->when($ownId, fn ($q) => $q->whereKeyNot($ownId))
                ->exists();

            if ($exists) {
                $fail('The variant SKU "'.$value.'" is already in use.');
            }
        };
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach ($this->input('variants', []) as $i => $row) {
                if (filled($row['sale_price'] ?? null) && (float) $row['sale_price'] >= (float) ($row['price'] ?? 0)) {
                    $validator->errors()->add("variants.{$i}.sale_price", 'A variant sale price must be lower than its price.');
                }
            }
        });
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'images.*' => 'image',
            'variants.*.name' => 'variant name',
            'variants.*.sku' => 'variant SKU',
            'variants.*.price' => 'variant price',
            'variants.*.stock' => 'variant stock',
        ];
    }
}
