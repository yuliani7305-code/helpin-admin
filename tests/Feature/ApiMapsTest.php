<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiMapsTest extends TestCase
{
    use RefreshDatabase;

    public function test_maps_config_is_public(): void
    {
        config([
            'google.maps.browser_key' => 'browser-test-key',
            'google.maps.country' => 'ID',
            'google.maps.language' => 'id',
        ]);

        $response = $this->getJson('/api/v1/maps/config');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('maps.browser_key', 'browser-test-key')
            ->assertJsonPath('maps.country', 'ID');
    }

    public function test_maps_autocomplete_uses_google_places(): void
    {
        config(['google.maps.server_key' => 'server-test-key']);
        Sanctum::actingAs(User::factory()->customer()->active()->create());

        Http::fake([
            'https://places.googleapis.com/v1/places:autocomplete' => Http::response([
                'suggestions' => [[
                    'placePrediction' => [
                        'placeId' => 'place-1',
                        'text' => ['text' => 'Monas, Jakarta'],
                        'structuredFormat' => [
                            'mainText' => ['text' => 'Monas'],
                            'secondaryText' => ['text' => 'Jakarta'],
                        ],
                    ],
                ]],
            ]),
        ]);

        $response = $this->getJson('/api/v1/maps/places/autocomplete?input=Monas');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('predictions.0.place_id', 'place-1')
            ->assertJsonPath('predictions.0.description', 'Monas, Jakarta');
    }

    public function test_maps_geocode_returns_coordinates(): void
    {
        config(['google.maps.server_key' => 'server-test-key']);
        Sanctum::actingAs(User::factory()->customer()->active()->create());

        Http::fake([
            'https://maps.googleapis.com/maps/api/geocode/json*' => Http::response([
                'status' => 'OK',
                'results' => [[
                    'place_id' => 'place-1',
                    'formatted_address' => 'Monas, Jakarta',
                    'geometry' => [
                        'location' => [
                            'lat' => -6.175392,
                            'lng' => 106.827153,
                        ],
                    ],
                ]],
            ]),
        ]);

        $response = $this->getJson('/api/v1/maps/geocode?address=Monas');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('results.0.formatted_address', 'Monas, Jakarta')
            ->assertJsonPath('results.0.lat', -6.175392);
    }
}
