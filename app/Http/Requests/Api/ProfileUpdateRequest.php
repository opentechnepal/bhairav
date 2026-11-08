<?php

namespace App\Http\Requests\Api;

class ProfileUpdateRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^98[0-9]{8}$/'],
            'avatar' => ['nullable', 'url', 'max:2048'],
        ];
    }
}
