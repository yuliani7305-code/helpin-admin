<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerAddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()
            ->customerAddresses()
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        return response()->json(['success' => true, 'addresses' => $addresses]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'label' => 'nullable|string|max:100',
            'address' => 'nullable|required_without_all:latitude,longitude|string|max:500',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'place_id' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
            'source' => ['nullable', Rule::in(['manual', 'current_location', 'map_pin'])],
            'is_default' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $makeDefault = (bool) ($data['is_default'] ?? ! $user->customerAddresses()->exists());
        $hasCoordinate = array_key_exists('latitude', $data) && array_key_exists('longitude', $data);

        $address = DB::transaction(function () use ($user, $data, $makeDefault, $hasCoordinate) {
            if ($makeDefault) {
                $user->customerAddresses()->update(['is_default' => false]);
            }

            return CustomerAddress::create([
                'user_id' => $user->id,
                'label' => $data['label'] ?? null,
                'address' => $data['address'] ?? $this->coordinateLabel((float) $data['latitude'], (float) $data['longitude']),
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'accuracy' => $data['accuracy'] ?? null,
                'place_id' => $data['place_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'source' => $data['source'] ?? ($hasCoordinate ? 'current_location' : 'manual'),
                'is_default' => $makeDefault,
            ]);
        });

        return response()->json(['success' => true, 'address' => $address], 201);
    }

    public function update(Request $request, CustomerAddress $address): JsonResponse
    {
        $this->authorizeAddress($request, $address);

        $data = $request->validate([
            'label' => 'nullable|string|max:100',
            'address' => 'sometimes|required|string|max:500',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'place_id' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
            'source' => ['nullable', Rule::in(['manual', 'current_location', 'map_pin'])],
            'is_default' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($request, $address, $data) {
            if ((bool) ($data['is_default'] ?? false)) {
                $request->user()->customerAddresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            $address->update($data);
        });

        return response()->json(['success' => true, 'address' => $address->fresh()]);
    }

    public function destroy(Request $request, CustomerAddress $address): JsonResponse
    {
        $this->authorizeAddress($request, $address);

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $request->user()
                ->customerAddresses()
                ->latest()
                ->first()
                ?->update(['is_default' => true]);
        }

        return response()->json(['success' => true, 'message' => 'Alamat berhasil dihapus.']);
    }

    public function setDefault(Request $request, CustomerAddress $address): JsonResponse
    {
        $this->authorizeAddress($request, $address);

        DB::transaction(function () use ($request, $address) {
            $request->user()->customerAddresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return response()->json(['success' => true, 'address' => $address->fresh()]);
    }

    private function authorizeAddress(Request $request, CustomerAddress $address): void
    {
        abort_if($address->user_id !== $request->user()->id, 403, 'Unauthorized.');
    }

    private function coordinateLabel(float $lat, float $lng): string
    {
        return number_format($lat, 6, '.', '').', '.number_format($lng, 6, '.', '');
    }
}
