<?php

namespace App\Http\Requests\Admin;

use App\Models\Banner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('content.manage');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'placement' => ['required', Rule::in(array_keys(Banner::PLACEMENTS))],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:190'],
            'subtitle' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:'.config('shop.uploads.image_mimes'), 'max:'.config('shop.uploads.image_max_kb')],
            'cta_label' => ['nullable', 'string', 'max:60'],
            // Internal path ("/shop") or an http(s) URL - blocks javascript: links.
            'cta_url' => ['nullable', 'string', 'max:255', 'regex:/^(\/(?!\/)|https?:\/\/)/i'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return ['cta_url.regex' => 'The link must start with "/" (internal page) or "http(s)://".'];
    }
}
