<?php

namespace App\Enums;

enum ParticipationType: string
{
    case Volunteer = 'vrijwilligerswerk';
    case WorkExperience = 'werkervaringsplek';
    case Participation = 'participatieplek';

    public function label(): string
    {
        return match ($this) {
            self::Volunteer => 'Vrijwilligerswerk',
            self::WorkExperience => 'Werkervaringsplek',
            self::Participation => 'Participatieplek',
        };
    }

    public function eyebrow(): string
    {
        return match ($this) {
            self::Volunteer => 'Vrijwillig',
            self::WorkExperience => 'Op weg naar werk',
            self::Participation => 'Stap voor stap',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Volunteer => 'Onbetaald werk bij een vereniging, school, zorginstelling of evenement. Je kiest zelf hoeveel tijd je geeft.',
            self::WorkExperience => 'Je werkt mee bij een lokale werkgever, met begeleiding. Je leert het vak en laat zien wat je kunt.',
            self::Participation => 'Zinvolle dagbesteding met structuur en contact, afgestemd op wat je aankunt. Begeleid door de gemeente.',
        };
    }

    public function audience(): string
    {
        return match ($this) {
            self::Volunteer => 'iedereen die iets wil betekenen voor het dorp',
            self::WorkExperience => 'mensen die werkervaring willen opdoen richting een betaalde baan',
            self::Participation => 'mensen voor wie betaald werk (nog) een te grote stap is',
        };
    }

    public function duration(): string
    {
        return match ($this) {
            self::Volunteer => 'Zo lang als je wilt, vaak een paar uur per week',
            self::WorkExperience => 'Meestal 3 tot 6 maanden',
            self::Participation => 'In overleg, met regelmatige evaluatie',
        };
    }
}
