<?php

namespace App\Enums;

enum EmploymentType: string
{
    case Fulltime = 'fulltime';
    case Parttime = 'parttime';
    case Temporary = 'tijdelijk';
    case SideJob = 'bijbaan';
    case Freelance = 'freelance';
    case Internship = 'stage';
    case Volunteer = 'vrijwilliger';

    public function label(): string
    {
        return match ($this) {
            self::Fulltime => 'Fulltime',
            self::Parttime => 'Parttime',
            self::Temporary => 'Tijdelijk',
            self::SideJob => 'Bijbaan',
            self::Freelance => 'Freelance',
            self::Internship => 'Stage',
            self::Volunteer => 'Vrijwilliger',
        };
    }

    /** Stages en vrijwilligersfuncties tellen niet mee voor de pakketlimiet. */
    public function isFree(): bool
    {
        return in_array($this, [self::Internship, self::Volunteer], true);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Fulltime => 'bg-brand-50 text-brand-700 ring-brand-200',
            self::Parttime => 'bg-sky-50 text-sky-800 ring-sky-200',
            self::Temporary => 'bg-violet-50 text-violet-800 ring-violet-200',
            self::SideJob => 'bg-teal-50 text-teal-800 ring-teal-200',
            self::Freelance => 'bg-zinc-100 text-zinc-700 ring-zinc-200',
            self::Internship => 'bg-amber-50 text-amber-800 ring-amber-200',
            self::Volunteer => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        };
    }
}
