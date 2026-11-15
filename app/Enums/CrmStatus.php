<?php

namespace App\Enums;

/** Waar we staan met een bedrijf (opvolgbord). */
enum CrmStatus: string
{
    case New = 'nieuw';
    case ReadyForUpdate = 'klaar-voor-update';
    case Mailed = 'gemaild';
    case Called = 'gebeld';
    case FollowUp = 'opvolgen';
    case Agreed = 'akkoord';
    case Customer = 'klant';
    case NotInterested = 'geen-interesse';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nieuw',
            self::ReadyForUpdate => 'Klaar voor update',
            self::Mailed => 'Gemaild',
            self::Called => 'Gebeld',
            self::FollowUp => 'Opvolgen',
            self::Agreed => 'Akkoord',
            self::Customer => 'Klant',
            self::NotInterested => 'Geen interesse',
        };
    }

    /** Filament-kleurnaam. */
    public function color(): string
    {
        return match ($this) {
            self::New => 'gray',
            self::ReadyForUpdate, self::FollowUp => 'warning',
            self::Mailed, self::Called => 'info',
            self::Agreed, self::Customer => 'success',
            self::NotInterested => 'danger',
        };
    }

    public function dot(): string
    {
        return match ($this->color()) {
            'gray' => '#71717a',
            'warning' => '#f59e0b',
            'info' => '#2563eb',
            'success' => '#16a34a',
            default => '#dc2626',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
