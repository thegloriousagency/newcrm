<?php

namespace App\Domain\Shared\Enums;

enum Currency: string
{
    case CAD = 'CAD';
    case USD = 'USD';

    public function label(): string
    {
        return match ($this) {
            self::CAD => 'CAD',
            self::USD => 'USD',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::CAD => 'CA$',
            self::USD => '$',
        };
    }
}
