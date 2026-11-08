<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rules;

class RegisterRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => $this->emailRules(unique: true),
            'phone' => ['required', 'regex:/^98[0-9]{8}$/'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ];
    }
}
