<?php

namespace App\Exceptions;

use Exception;

class OrderException extends Exception
{
    public static function emptyCart(): self
    {
        return new self('Cart is empty.');
    }

    public static function insufficientStock(string $productName, int $requested, int $available): self
    {
        return new self("Insufficient stock for \"{$productName}\". Requested {$requested}, available {$available}.");
    }

    public static function invalidStatusTransition(string $from, string $to): self
    {
        return new self("Cannot transition order from \"{$from}\" to \"{$to}\".");
    }

    public static function cannotCancel(string $status): self
    {
        return new self("Orders with status \"{$status}\" cannot be cancelled.");
    }
}
