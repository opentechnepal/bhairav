<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^98[0-9]{8}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,webp,gif', 'max:5120'],
            'remove_avatar' => ['sometimes', 'boolean'],
        ];
    }
}
