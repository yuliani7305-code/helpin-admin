<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderLocation;
use App\Models\Worker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderLocationController extends Controller
{
    public function latest(Request $request, Order $order): JsonResponse
    {
        if (! $this->canAccessOrder($request, $order)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $location = $order->locations()->latest('recorded_at')->first();

        return response()->json([
            'success' => true,
            'location' => $location,
            'poll_interval_seconds' => config('mobile.tracking_poll_seconds'),
        ]);
    }

    public function history(Request $request, Order $order): JsonResponse
    {
        if (! $this->canAccessOrder($request, $order)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $locations = $order->locations()
            ->latest('recorded_at')
            ->limit((int) $request->integer('limit', 50))
            ->get()
            ->reverse()
            ->values();

        return response()->json(['success' => true, 'locations' => $locations]);
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        $worker = Worker::where('user_id', $request->user()->id)->first();

        if (! $worker || $order->worker_id !== $worker->id) {
            return response()->json(['success' => false, 'message' => 'Hanya worker pesanan ini yang bisa mengirim lokasi.'], 403);
        }

        if (! in_array($order->status, ['confirmed', 'on_the_way', 'in_progress'], true)) {
            return response()->json(['success' => false, 'message' => 'Tracking hanya aktif pada pesanan berjalan.'], 422);
        }

        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'heading' => 'nullable|numeric|min:0|max:360',
            'speed' => 'nullable|numeric|min:0',
            'recorded_at' => 'nullable|date',
        ]);

        $location = OrderLocation::create([
            'order_id' => $order->id,
            'worker_id' => $worker->id,
            'user_id' => $request->user()->id,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy' => $data['accuracy'] ?? null,
            'heading' => $data['heading'] ?? null,
            'speed' => $data['speed'] ?? null,
            'recorded_at' => $data['recorded_at'] ?? now(),
        ]);

        return response()->json(['success' => true, 'location' => $location], 201);
    }

    private function canAccessOrder(Request $request, Order $order): bool
    {
        $user = $request->user();

        return $order->customer_id === $user->id || $order->worker?->user_id === $user->id;
    }
}
