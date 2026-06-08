<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MapsController extends Controller
{
    public function config(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'maps' => [
                'browser_key' => config('google.maps.browser_key'),
                'configured' => $this->hasConfiguredGoogleMapsKey(),
                'country' => config('google.maps.country'),
                'language' => config('google.maps.language'),
                'default_center' => config('google.maps.default_center'),
            ],
        ]);
    }

    public function autocomplete(Request $request): JsonResponse
    {
        $data = $request->validate([
            'input' => 'required|string|min:2|max:255',
            'session_token' => 'nullable|string|max:255',
        ]);

        if (! $this->hasConfiguredGoogleMapsKey()) {
            return response()->json(['success' => true, 'predictions' => []]);
        }

        $response = $this->placesPost('/places:autocomplete', array_filter([
            'input' => $data['input'],
            'includedRegionCodes' => [strtolower(config('google.maps.country'))],
            'languageCode' => config('google.maps.language'),
            'sessionToken' => $data['session_token'] ?? null,
        ]));

        $predictions = collect($response['suggestions'] ?? [])->map(function ($item) {
            $place = $item['placePrediction'] ?? [];

            return [
                'place_id' => $place['placeId'] ?? null,
                'description' => $place['text']['text'] ?? null,
                'main_text' => $place['structuredFormat']['mainText']['text'] ?? ($place['text']['text'] ?? null),
                'secondary_text' => $place['structuredFormat']['secondaryText']['text'] ?? null,
            ];
        });

        return response()->json(['success' => true, 'predictions' => $predictions]);
    }

    public function geocode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address' => 'nullable|string|max:500|required_without:place_id',
            'place_id' => 'nullable|string|max:255|required_without:address',
        ]);

        if (! $this->hasConfiguredGoogleMapsKey()) {
            return response()->json(['success' => true, 'results' => []]);
        }

        $response = $this->mapsGet('/geocode/json', [
            'address' => $data['address'] ?? null,
            'place_id' => $data['place_id'] ?? null,
            'language' => config('google.maps.language'),
            'region' => strtolower(config('google.maps.country')),
        ]);

        return response()->json([
            'success' => true,
            'results' => collect($response['results'] ?? [])->map(fn ($item) => [
                'place_id' => $item['place_id'] ?? null,
                'formatted_address' => $item['formatted_address'] ?? null,
                'lat' => $item['geometry']['location']['lat'] ?? null,
                'lng' => $item['geometry']['location']['lng'] ?? null,
            ]),
        ]);
    }

    public function reverseGeocode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        if (! $this->hasConfiguredGoogleMapsKey()) {
            return response()->json([
                'success' => true,
                'results' => [[
                    'place_id' => null,
                    'formatted_address' => $this->coordinateLabel((float) $data['lat'], (float) $data['lng']),
                    'lat' => (float) $data['lat'],
                    'lng' => (float) $data['lng'],
                ]],
            ]);
        }

        $response = $this->mapsGet('/geocode/json', [
            'latlng' => $data['lat'].','.$data['lng'],
            'language' => config('google.maps.language'),
        ]);

        return response()->json([
            'success' => true,
            'results' => collect($response['results'] ?? [])->map(fn ($item) => [
                'place_id' => $item['place_id'] ?? null,
                'formatted_address' => $item['formatted_address'] ?? null,
                'lat' => $item['geometry']['location']['lat'] ?? null,
                'lng' => $item['geometry']['location']['lng'] ?? null,
            ]),
        ]);
    }

    public function distance(Request $request): JsonResponse
    {
        $data = $request->validate([
            'origin_lat' => 'required|numeric|between:-90,90',
            'origin_lng' => 'required|numeric|between:-180,180',
            'destination_lat' => 'required|numeric|between:-90,90',
            'destination_lng' => 'required|numeric|between:-180,180',
        ]);

        if (! $this->hasConfiguredGoogleMapsKey()) {
            $meters = $this->haversineMeters(
                (float) $data['origin_lat'],
                (float) $data['origin_lng'],
                (float) $data['destination_lat'],
                (float) $data['destination_lng'],
            );

            return response()->json([
                'success' => true,
                'distance' => [
                    'status' => 'OK',
                    'distance_text' => $meters >= 1000
                        ? number_format($meters / 1000, 1, ',', '.').' km'
                        : number_format($meters, 0, ',', '.').' m',
                    'distance_meters' => (int) round($meters),
                    'duration_text' => null,
                    'duration_seconds' => null,
                ],
            ]);
        }

        $response = $this->mapsGet('/distancematrix/json', [
            'origins' => $data['origin_lat'].','.$data['origin_lng'],
            'destinations' => $data['destination_lat'].','.$data['destination_lng'],
            'language' => config('google.maps.language'),
            'units' => 'metric',
        ]);

        $element = $response['rows'][0]['elements'][0] ?? [];

        return response()->json([
            'success' => true,
            'distance' => [
                'status' => $element['status'] ?? null,
                'distance_text' => $element['distance']['text'] ?? null,
                'distance_meters' => $element['distance']['value'] ?? null,
                'duration_text' => $element['duration']['text'] ?? null,
                'duration_seconds' => $element['duration']['value'] ?? null,
            ],
        ]);
    }

    private function mapsGet(string $path, array $query): array
    {
        $key = config('google.maps.server_key');

        abort_if(! $this->isConfiguredKey($key), 503, 'GOOGLE_MAPS_SERVER_KEY belum dikonfigurasi.');

        try {
            $response = Http::acceptJson()
                ->timeout(12)
                ->get('https://maps.googleapis.com/maps/api'.$path, array_filter($query) + [
                    'key' => $key,
                ]);
        } catch (ConnectionException) {
            abort(502, 'Google Maps API belum bisa dihubungi dari server.');
        }

        abort_if(!$response->ok(), 502, 'Google Maps API tidak merespons.');
        abort_if(!in_array($response->json('status'), ['OK', 'ZERO_RESULTS'], true), 422, $response->json('error_message') ?: 'Google Maps API error.');

        return $response->json();
    }

    private function placesPost(string $path, array $payload): array
    {
        $key = config('google.maps.server_key');

        abort_if(! $this->isConfiguredKey($key), 503, 'GOOGLE_MAPS_SERVER_KEY belum dikonfigurasi.');

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-Goog-Api-Key' => $key,
                    'X-Goog-FieldMask' => 'suggestions.placePrediction.placeId,suggestions.placePrediction.text,suggestions.placePrediction.structuredFormat',
                ])
                ->timeout(12)
                ->post('https://places.googleapis.com/v1'.$path, $payload);
        } catch (ConnectionException) {
            abort(502, 'Google Places API belum bisa dihubungi dari server.');
        }

        abort_if(!$response->ok(), 502, $response->json('error.message') ?: 'Google Places API tidak merespons.');

        return $response->json();
    }

    private function hasConfiguredGoogleMapsKey(): bool
    {
        return $this->isConfiguredKey(config('google.maps.server_key'));
    }

    private function isConfiguredKey(?string $key): bool
    {
        $key = trim((string) $key);

        return $key !== ''
            && ! str_contains(strtoupper($key), 'ISI_')
            && ! str_contains(strtoupper($key), 'API_KEY_KAMU');
    }

    private function coordinateLabel(float $lat, float $lng): string
    {
        return number_format($lat, 6, '.', '').', '.number_format($lng, 6, '.', '');
    }

    private function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000;
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);
        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
