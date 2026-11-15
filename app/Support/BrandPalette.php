<?php

namespace App\Support;

/**
 * Leidt uit één merkkleur een hele schaal af (50–950), zodat knoppen, links en
 * accenten per site in de eigen kleur staan. Bij een lichte merkkleur wordt de
 * tekst op knoppen donker en gebruiken links een donkerdere tint.
 */
class BrandPalette
{
    /** mengfactor met wit (positief) of zwart (negatief) per tint */
    private const STEPS = [
        50 => 0.94, 100 => 0.88, 200 => 0.76, 300 => 0.58, 400 => 0.32,
        500 => 0.14, 600 => 0.0, 700 => -0.16, 800 => -0.32, 900 => -0.48, 950 => -0.66,
    ];

    /** @return array<int, string> */
    public static function scale(string $hex): array
    {
        [$r, $g, $b] = self::rgb($hex);
        $out = [];
        foreach (self::STEPS as $step => $mix) {
            $target = $mix >= 0 ? 255 : 0;
            $f = abs($mix);
            $out[$step] = sprintf('#%02x%02x%02x',
                (int) round($r + ($target - $r) * $f),
                (int) round($g + ($target - $g) * $f),
                (int) round($b + ($target - $b) * $f));
        }

        return $out;
    }

    public static function isLight(string $hex): bool
    {
        [$r, $g, $b] = self::rgb($hex);
        $lum = fn ($c) => ($c /= 255) <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        return (0.2126 * $lum($r) + 0.7152 * $lum($g) + 0.0722 * $lum($b)) > 0.45;
    }

    public static function css(string $hex): string
    {
        $scale = self::scale($hex);
        $light = self::isLight($hex);
        $vars = collect($scale)->map(fn ($c, $step) => "--color-brand-{$step}:{$c}")->all();
        $vars[] = '--color-on-brand:'.($light ? '#18181b' : '#ffffff');

        // Bij een lichte kleur: tekstlinks in een donkerdere tint (700→900).
        if ($light) {
            $vars[] = '--color-brand-700:'.$scale[900];
        }

        return ':root{'.implode(';', $vars).'}';
    }

    /** @return array{0:int,1:int,2:int} */
    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (! preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            $hex = 'd20929';
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
