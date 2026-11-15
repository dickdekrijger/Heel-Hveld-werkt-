<?php

namespace Tests\Unit;

use App\Services\Geocoder;
use PHPUnit\Framework\TestCase;

class GeocoderTest extends TestCase
{
    public function test_normalizes_dutch_postcodes(): void
    {
        $this->assertSame('3371AS', Geocoder::normalize(' 3371 as '));
        $this->assertSame('3372', Geocoder::normalize('3372'));
        $this->assertNull(Geocoder::normalize('0371AS'));
        $this->assertNull(Geocoder::normalize('hallo'));
    }

    public function test_distance_and_travel_time(): void
    {
        // Giessendam → Boven-Hardinxveld, ongeveer 4 km.
        $km = Geocoder::distanceKm(51.8276, 4.8340, 51.8241, 4.8902);

        $this->assertEqualsWithDelta(3.9, $km, 0.2);
        $this->assertSame(21, Geocoder::travelMinutes($km, 'fietsen'));
        $this->assertGreaterThan(60, Geocoder::travelMinutes($km, 'lopen'));
    }
}
