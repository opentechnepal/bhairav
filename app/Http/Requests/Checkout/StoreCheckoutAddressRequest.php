<?php

namespace App\Http\Requests\Checkout;

use Illuminate\Foundation\Http\FormRequest;

class StoreCheckoutAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'first_name' => ['required_without:address_id', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required_without:address_id', 'regex:/^98[0-9]{8}$/'],
            'province' => ['required_without:address_id', 'string', 'max:255'],
            'district' => ['required_without:address_id', 'string', 'max:255'],
            'municipality' => ['nullable', 'string', 'max:255'],
            'ward' => ['nullable', 'string', 'max:50'],
            'street' => ['required_without:address_id', 'string', 'max:500'],
            'country_code' => ['nullable', 'string', 'size:2'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('first_name') || $this->filled('last_name')) {
            $this->merge([
                'name' => trim(($this->first_name ?? '').' '.($this->last_name ?? '')),
            ]);
        }

        $this->merge([
            'country_code' => $this->country_code ?? 'NP',
        ]);
    }
}
