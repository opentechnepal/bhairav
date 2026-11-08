<?php

namespace App\Support;

class EmailValidation
{
    /**
     * @return list<string>
     */
    public static function rules(bool $required = true, bool $unique = false): array
    {
        $format = app()->isProduction() ? 'email:rfc,dns' : 'email:rfc';

        $rules = $required ? ['required'] : ['nullable'];
        $rules[] = 'string';
        $rules[] = $format;
        $rules[] = 'max:255';

        if ($unique) {
            $rules[] = 'unique:users,email';
        }

        return $rules;
    }
}
