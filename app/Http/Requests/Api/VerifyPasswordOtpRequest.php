<?php

namespace App\Http\Requests\Api;

class VerifyPasswordOtpRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => $this->emailRules(),
            'code' => ['required', 'string', 'digits:6'],
        ];
    }
}
