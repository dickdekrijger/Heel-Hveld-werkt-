<?php

namespace App\Enums;

enum AlertFrequency: string
{
    case Instant = 'direct';
    case Weekly = 'wekelijks';

    public function label(): string
    {
        return match ($this) {
            self::Instant => 'Direct',
            self::Weekly => 'Wekelijks',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Instant => 'Een mail zodra er een nieuwe vacature online komt.',
            self::Weekly => 'Elke vrijdagochtend één mail met de nieuwe vacatures van die week.',
        };
    }
}
