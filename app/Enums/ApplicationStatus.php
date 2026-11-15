<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case New = 'new';
    case Viewed = 'viewed';
    case Invited = 'invited';
    case Rejected = 'rejected';
    case Hired = 'hired';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nieuw',
            self::Viewed => 'Bekeken',
            self::Invited => 'Uitgenodigd',
            self::Rejected => 'Afgewezen',
            self::Hired => 'Aangenomen',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::New => 'bg-brand-50 text-brand-700 ring-brand-200',
            self::Viewed => 'bg-ink-100 text-ink-700 ring-ink-200',
            self::Invited => 'bg-sky-50 text-sky-800 ring-sky-200',
            self::Rejected => 'bg-ink-50 text-ink-500 ring-ink-200',
            self::Hired => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Viewed => 'gray',
            self::Invited => 'info',
            self::Rejected => 'danger',
            self::Hired => 'success',
        };
    }
}
