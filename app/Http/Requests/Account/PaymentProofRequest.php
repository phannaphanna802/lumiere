<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class PaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('submitPaymentProof', $this->route('order'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'transaction_reference' => ['required', 'string', 'max:120'],
            // Real MIME sniffing ("mimes"), size limit, and stored on the PRIVATE disk.
            'proof' => [
                'required', 'file',
                'mimes:'.config('shop.uploads.proof_mimes'),
                'max:'.config('shop.uploads.proof_max_kb'),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['proof' => 'payment slip'];
    }
}
