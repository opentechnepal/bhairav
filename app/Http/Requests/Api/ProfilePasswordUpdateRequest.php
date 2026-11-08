<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rules\Password;

class ProfilePasswordUpdateRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
