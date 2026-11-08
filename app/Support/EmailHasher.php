<?php

namespace App\Support;

class EmailHasher
{
    public static function hash(string $email): string
    {
        return hash('sha256', strtolower(trim($email)));
    }
}
