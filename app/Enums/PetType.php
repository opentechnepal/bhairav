<?php

namespace App\Enums;

enum PetType: string
{
    case Dog = 'dog';
    case Cat = 'cat';
    case Bird = 'bird';
    case Fish = 'fish';
    case SmallAnimal = 'small_animal';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Dog => 'Dog',
            self::Cat => 'Cat',
            self::Bird => 'Bird',
            self::Fish => 'Fish',
            self::SmallAnimal => 'Small animal',
            self::General => 'General',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
