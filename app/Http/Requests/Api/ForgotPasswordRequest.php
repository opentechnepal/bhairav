<?php

namespace App\Http\Requests\Api;

class ForgotPasswordRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => $this->emailRules(),
        ];
    }
}
