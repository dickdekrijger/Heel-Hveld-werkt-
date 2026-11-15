<?php

namespace App\Enums;

enum ParticipationStatus: string
{
    case New = 'new';
    case Intake = 'intake';
    case Matched = 'matched';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nieuw',
            self::Intake => 'Kennismaking',
            self::Matched => 'Gematcht',
            self::Closed => 'Afgesloten',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Intake => 'info',
            self::Matched => 'success',
            self::Closed => 'gray',
        };
    }
}
