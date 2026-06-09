<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use App\Models\Worker;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkerController extends Controller
{
    // List available workers (optionally filter by category)
    public function index(Request $request): JsonResponse
    {
        $categoryId = $request->category_id;
        $query = Worker::with(['user:id,name,avatar,phone', 'category', 'serviceCategories'])
            ->where('verification_status', 'verified')
            ->where('availability', 'available')
            ->whereHas('user', fn($q) => $q->where('status', 'active'));

        if ($categoryId) {
            $query->where(function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId)
                    ->orWhereHas('serviceCategories', fn ($skillQuery) => $skillQuery->where('service_categories.id', $categoryId));
            });
        }

        if ($search = $request->search) {
            $query->whereHas('user', fn($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $workers = $query->orderByDesc('rating')->paginate(15);
        $workers->getCollection()->transform(function (Worker $worker) use ($categoryId) {
            $worker->setAttribute('matched_category_id', $categoryId ?: $worker->category_id);
            return $worker;
        });

        return response()->json(['success' => true, 'data' => $workers]);
    }

    // Worker profile (public view)
    public function show(Worker $worker): JsonResponse
    {
        $worker->load([
            'user:id,name,avatar,phone',
            'category',
            'serviceCategories',
            'reviews' => fn($q) => $q->where('status', 'active')
                                     ->with('reviewer:id,name,avatar')
                                     ->latest()->limit(10),
        ]);

        return response()->json(['success' => true, 'worker' => $worker]);
    }

    // Worker registers / updates their own profile
    public function profile(Request $request): JsonResponse
    {
        $worker = Worker::firstOrCreate(['user_id' => $request->user()->id]);

        if (! $worker->category_id) {
            $worker->update([
                'category_id' => ServiceCategory::where('is_active', true)->orderBy('sort_order')->value('id'),
            ]);
        }

        $worker->load(['category', 'serviceCategories']);

        return response()->json(['success' => true, 'worker' => $worker]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user   = $request->user();
        $worker = Worker::firstOrCreate(['user_id' => $user->id]);

        $data = $request->validate([
            'category_id'  => 'nullable|exists:service_categories,id',
            'category_ids' => 'nullable|array|min:1',
            'category_ids.*' => 'integer|exists:service_categories,id',
            'bio'          => 'nullable|string|max:1000',
            'location'     => 'nullable|string|max:255',
            'location_lat' => 'nullable|numeric|between:-90,90',
            'location_lng' => 'nullable|numeric|between:-180,180',
            'location_updated_at' => 'nullable|date',
            'availability' => 'nullable|in:available,busy,offline',
        ]);

        $categoryIds = collect($data['category_ids'] ?? [])
            ->when(isset($data['category_id']), fn ($items) => $items->prepend($data['category_id']))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($categoryIds) && ! $worker->category_id) {
            return response()->json(['success' => false, 'message' => 'Pilih minimal satu keahlian.'], 422);
        }

        $worker->update([
            'category_id' => $categoryIds[0] ?? $worker->category_id,
            'bio' => $data['bio'] ?? $worker->bio,
            'location' => $data['location'] ?? $worker->location,
            'location_lat' => $data['location_lat'] ?? $worker->location_lat,
            'location_lng' => $data['location_lng'] ?? $worker->location_lng,
            'location_updated_at' => isset($data['location_lat'], $data['location_lng'])
                ? ($data['location_updated_at'] ?? now())
                : $worker->location_updated_at,
            'availability' => $data['availability'] ?? $worker->availability,
        ]);

        if (! empty($categoryIds)) {
            $worker->serviceCategories()->sync($categoryIds);
        }

        // Update user role
        $user->update(['role' => 'worker']);

        $worker->load(['category', 'serviceCategories']);

        return response()->json(['success' => true, 'worker' => $worker]);
    }

    // Worker submits verification documents
    public function submitVerification(Request $request): JsonResponse
    {
        $user   = $request->user();
        $worker = Worker::firstOrCreate(['user_id' => $user->id]);

        if ($worker->verification_status === 'verified') {
            return response()->json(['success' => false, 'message' => 'Anda sudah terverifikasi.'], 422);
        }

        // In production: handle file upload to storage
        $worker->update([
            'verification_status' => 'pending',
            'ktp_image'           => $request->ktp_image   ?? $worker->ktp_image,
            'selfie_image'        => $request->selfie_image ?? $worker->selfie_image,
        ]);

        return response()->json(['success' => true, 'message' => 'Dokumen berhasil dikirim, menunggu verifikasi admin.']);
    }

    // Worker updates availability
    public function setAvailability(Request $request): JsonResponse
    {
        $request->validate(['availability' => 'required|in:available,busy,offline']);

        $user   = $request->user();
        $worker = Worker::where('user_id', $user->id)->firstOrFail();
        $worker->update(['availability' => $request->availability]);

        return response()->json(['success' => true, 'availability' => $request->availability]);
    }

    // Worker's own orders
    public function myOrders(Request $request): JsonResponse
    {
        $user   = $request->user();
        $worker = Worker::where('user_id', $user->id)->firstOrFail();

        $orders = $worker->orders()
            ->with(['customer:id,name,avatar,phone', 'worker.user:id,name,avatar,phone', 'category', 'transaction'])
            ->when($request->status, fn($q, $v) => $q->where('status', $v))
            ->latest()
            ->paginate(15);

        return response()->json(['success' => true, 'data' => $orders]);
    }

    // Worker's single order detail
    public function showOrder(Request $request, int $orderId): JsonResponse
    {
        $user   = $request->user();
        $worker = Worker::where('user_id', $user->id)->firstOrFail();

        $order = $worker->orders()
            ->with([
                'customer:id,name,avatar,phone',
                'worker.user:id,name,avatar,phone',
                'category',
                'transaction',
                'review',
            ])
            ->where('id', $orderId)
            ->firstOrFail();

        return response()->json(['success' => true, 'order' => $order]);
    }

    // Worker accepts an order
    public function acceptOrder(Request $request, int $orderId): JsonResponse
    {
        $user   = $request->user();
        $worker = Worker::where('user_id', $user->id)->firstOrFail();

        $order = $worker->orders()
            ->with(['customer:id,name,avatar,phone', 'worker.user:id,name,avatar,phone', 'category', 'transaction'])
            ->where('id', $orderId)
            ->where('status', 'waiting')
            ->firstOrFail();
        $order->update(['status' => 'confirmed']);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan diterima.',
            'order' => $order->fresh(['customer:id,name,avatar,phone', 'worker.user:id,name,avatar,phone', 'category', 'transaction']),
        ]);
    }

    // Worker updates order status
    public function updateOrderStatus(Request $request, int $orderId, WalletService $wallets): JsonResponse
    {
        $request->validate(['status' => 'required|in:on_the_way,in_progress,completed']);

        $user   = $request->user();
        $worker = Worker::where('user_id', $user->id)->firstOrFail();
        $order  = $worker->orders()->where('id', $orderId)->firstOrFail();

        $validTransitions = [
            'confirmed'  => ['on_the_way'],
            'on_the_way' => ['in_progress'],
            'in_progress'=> ['completed'],
        ];

        if (!in_array($request->status, $validTransitions[$order->status] ?? [])) {
            return response()->json([
                'success' => false,
                'message' => "Tidak bisa mengubah status dari {$order->status} ke {$request->status}.",
            ], 422);
        }

        $updates = ['status' => $request->status];
        if ($request->status === 'in_progress') $updates['started_at']   = now();
        if ($request->status === 'completed')   $updates['completed_at'] = now();

        $order->update($updates);

        // Update worker stats if completed
        if ($request->status === 'completed') {
            $worker->increment('total_orders');
            $worker->increment('total_earnings', $order->worker_earning);
            $wallets->payoutWorker($order->fresh(['worker.user', 'customer']));
        }

        return response()->json([
            'success' => true,
            'order' => $order->fresh(['customer:id,name,avatar,phone', 'worker.user:id,name,avatar,phone', 'category', 'transaction']),
        ]);
    }
}
