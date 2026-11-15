<?php

namespace App\Services;

use App\Models\PostcodeLocation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Zet een Nederlandse postcode om in coördinaten via de PDOK Locatieserver
 * (gratis, open data van de overheid). Resultaten worden in de database bewaard.
 */
class Geocoder
{
    public const ENDPOINT = 'https://api.pdok.nl/bzk/locatieserver/search/v3_1/free';

    public static function normalize(?string $postcode): ?string
    {
        $clean = strtoupper(preg_replace('/\s+/', '', (string) $postcode));

        return preg_match('/^[1-9][0-9]{3}([A-Z]{2})?$/', $clean) ? $clean : null;
    }

    /** @return array{lat: float, lng: float}|null */
    public function locate(?string $postcode): ?array
    {
        $postcode = self::normalize($postcode);

        if ($postcode === null) {
            return null;
        }

        if ($known = PostcodeLocation::find($postcode)) {
            return ['lat' => $known->latitude, 'lng' => $known->longitude];
        }

        try {
            $response = Http::timeout(5)->get(self::ENDPOINT, [
                'q' => $postcode,
                'fq' => 'type:postcode',
                'rows' => 1,
                'fl' => 'centroide_ll,postcode,woonplaatsnaam',
            ]);

            $doc = $response->json('response.docs.0');
        } catch (Throwable $e) {
            Log::warning('Geocoding mislukt', ['postcode' => $postcode, 'error' => $e->getMessage()]);

            return null;
        }

        if (! $doc || ! preg_match('/POINT\(([-\d.]+) ([-\d.]+)\)/', $doc['centroide_ll'] ?? '', $m)) {
            return null;
        }

        $location = PostcodeLocation::create([
            'postcode' => $postcode,
            'longitude' => (float) $m[1],
            'latitude' => (float) $m[2],
            'city' => $doc['woonplaatsnaam'] ?? null,
        ]);

        return ['lat' => $location->latitude, 'lng' => $location->longitude];
    }

    /** Afstand hemelsbreed in kilometers. */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Geschatte reistijd in minuten. Hemelsbrede afstand x 1,3 als omrijfactor,
     * fietsen 15 km/u, lopen 5 km/u.
     */
    public static function travelMinutes(float $km, string $mode = 'fietsen'): int
    {
        $speed = $mode === 'lopen' ? 5.0 : 15.0;

        return (int) ceil(($km * 1.3) / $speed * 60);
    }
}
