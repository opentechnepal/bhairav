<?php

namespace App\Http\Requests\Api;

use App\Support\EmailValidation;
use Illuminate\Foundation\Http\FormRequest;

abstract class BaseApiRequest extends FormRequest
{
    protected int $maxStringLength = 10000;

    /**
     * @return list<string>
     */
    protected function emailRules(bool $unique = false): array
    {
        return EmailValidation::rules(unique: $unique);
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->sanitizeInput($this->all()));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sanitizeInput(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = mb_substr(strip_tags($value), 0, $this->maxStringLength);
            } elseif (is_array($value)) {
                $data[$key] = $this->sanitizeInput($value);
            }
        }

        return $data;
    }
}
