<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Concept = 'concept';
    case Open = 'open';
    case Paid = 'betaald';
    case Credited = 'gecrediteerd';

    public function label(): string
    {
        return match ($this) {
            self::Concept => 'Concept',
            self::Open => 'Open',
            self::Paid => 'Betaald',
            self::Credited => 'Gecrediteerd',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Concept => 'gray',
            self::Open => 'warning',
            self::Paid => 'success',
            self::Credited => 'info',
        };
    }
}
