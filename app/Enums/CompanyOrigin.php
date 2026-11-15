<?php

namespace App\Enums;

enum CompanyOrigin: string
{
    case SelfRegistered = 'zelf';
    case Prepared = 'voorbereid';

    public function label(): string
    {
        return match ($this) {
            self::SelfRegistered => 'Zelf aangemeld',
            self::Prepared => 'Door ons voorbereid of geonboard',
        };
    }

    public function shortLabel(): string
    {
        return $this === self::SelfRegistered ? 'Zelf' : 'Voorbereid';
    }
}
