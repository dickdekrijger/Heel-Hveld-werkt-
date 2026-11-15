<?php

namespace App\Enums;

enum OfferStatus: string
{
    case New = 'new';
    case InProgress = 'in-behandeling';
    case Placed = 'geplaatst';
    case Closed = 'afgesloten';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nieuw',
            self::InProgress => 'In behandeling',
            self::Placed => 'Plek ingevuld',
            self::Closed => 'Afgesloten',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::InProgress => 'info',
            self::Placed => 'success',
            self::Closed => 'gray',
        };
    }
}
