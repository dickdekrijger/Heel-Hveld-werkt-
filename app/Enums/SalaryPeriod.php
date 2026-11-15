<?php

namespace App\Enums;

enum SalaryPeriod: string
{
    case Hour = 'uur';
    case Month = 'maand';
    case Year = 'jaar';

    public function label(): string
    {
        return match ($this) {
            self::Hour => 'Per uur',
            self::Month => 'Per maand',
            self::Year => 'Per jaar',
        };
    }

    public function suffix(): string
    {
        return match ($this) {
            self::Hour => 'p/u',
            self::Month => 'p/m',
            self::Year => 'p/j',
        };
    }
}
