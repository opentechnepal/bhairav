<?php

namespace App\Http\Requests\Api;

class GoogleAuthRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_token' => ['required', 'string', 'max:8192'],
        ];
    }
}
