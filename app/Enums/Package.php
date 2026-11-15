<?php

namespace App\Enums;

enum Package: string
{
    case Small = 'klein';
    case Medium = 'middel';
    case Large = 'groot';
    case Custom = 'op-maat';

    public function label(): string
    {
        return match ($this) {
            self::Small => 'Klein',
            self::Medium => 'Middel',
            self::Large => 'Groot',
            self::Custom => 'Op maat',
        };
    }

    public function range(): string
    {
        return match ($this) {
            self::Small => '1–2 vacatures online',
            self::Medium => '3–10 vacatures online',
            self::Large => '11–25 vacatures online',
            self::Custom => '26+ vacatures online',
        };
    }

    /** Maximaal aantal betaalde (niet-stage, niet-vrijwilliger) vacatures tegelijk online. */
    public function limit(): ?int
    {
        return match ($this) {
            self::Small => 2,
            self::Medium => 10,
            self::Large => 25,
            self::Custom => null,
        };
    }

    /** Prijs per maand in euro's, ex btw. Null = op aanvraag. */
    public function monthlyPrice(): ?int
    {
        return match ($this) {
            self::Small => 59,
            self::Medium => 159,
            self::Large => 259,
            self::Custom => null,
        };
    }

    public function hasCvDatabase(): bool
    {
        return $this !== self::Small;
    }

    public function isPopular(): bool
    {
        return $this === self::Medium;
    }
}
