<?php

namespace Tests\Feature;

use App\Models\PostcodeLocation;
use App\Services\Geocoder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeocoderFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_looks_up_postcode_at_pdok_and_caches_it(): void
    {
        Http::fake([Geocoder::ENDPOINT.'*' => Http::response([
            'response' => ['docs' => [['centroide_ll' => 'POINT(4.83395892 51.82764435)', 'woonplaatsnaam' => 'Hardinxveld-Giessendam']]],
        ])]);

        $point = app(Geocoder::class)->locate('3371 AS');
        app(Geocoder::class)->locate('3371AS');

        $this->assertEqualsWithDelta(51.8276, $point['lat'], 0.0001);
        $this->assertSame('Hardinxveld-Giessendam', PostcodeLocation::find('3371AS')->city);
        Http::assertSentCount(1);
    }

    public function test_returns_null_when_service_fails(): void
    {
        Http::fake([Geocoder::ENDPOINT.'*' => Http::response(null, 500)]);

        $this->assertNull(app(Geocoder::class)->locate('3371AS'));
    }
}
