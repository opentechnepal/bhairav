<?php

namespace App\Http\Requests\Api;

class LoginRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => $this->emailRules(),
            'password' => ['required', 'string'],
        ];
    }
}
