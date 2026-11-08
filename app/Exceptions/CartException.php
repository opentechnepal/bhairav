<?php

namespace App\Exceptions;

use Exception;

class CartException extends Exception
{
    public static function insufficientStock(): self
    {
        return new self('Insufficient stock for the requested quantity.');
    }

    public static function invalidCoupon(string $message): self
    {
        return new self($message);
    }

    public static function productUnavailable(): self
    {
        return new self('This product is not available.');
    }
}
