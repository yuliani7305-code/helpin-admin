<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\Promo;
use App\Models\ServiceCategory;
use App\Models\Worker;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user   = $request->user();
        $orders = Order::with(['worker.user','category'])
            ->where('customer_id', $user->id)
            ->when($request->status, fn($q,$v) => $q->where('status',$v))
            ->latest()->paginate(15);

        return response()->json(['success' => true, 'data' => $orders]);
    }

    public function store(Request $request, WalletService $wallets): JsonResponse
    {
        $data = $request->validate([
            'category_id'    => 'required|exists:service_categories,id',
            'worker_id'      => 'nullable|exists:workers,id',
            'description'    => 'required|string|max:1000',
            'customer_address_id' => 'nullable|exists:customer_addresses,id',
            'location'       => 'nullable|required_without:customer_address_id|string|max:500',
            'location_lat'   => 'nullable|numeric|between:-90,90',
            'location_lng'   => 'nullable|numeric|between:-180,180',
            'place_id'       => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,wallet,gopay,ovo,dana,qris,bca,mandiri,shopeepay',
            'scheduled_at'   => 'nullable|date|after:now',
            'notes'          => 'nullable|string|max:500',
            'promo_code'     => 'nullable|string',
            'total_amount'   => 'required|numeric|min:1000',
            'create_payment'  => 'nullable|boolean',
        ]);
        $shouldCreatePayment = $request->boolean('create_payment', true);

        if (! empty($data['customer_address_id'])) {
            $customerAddress = CustomerAddress::where('user_id', $request->user()->id)
                ->find($data['customer_address_id']);

            if (! $customerAddress) {
                return response()->json([
                    'success' => false,
                    'message' => 'Alamat tersimpan tidak ditemukan.',
                ], 422);
            }

            $data['location'] = $data['location'] ?? $customerAddress->address;
            $data['location_lat'] = $data['location_lat'] ?? $customerAddress->latitude;
            $data['location_lng'] = $data['location_lng'] ?? $customerAddress->longitude;
            $data['place_id'] = $data['place_id'] ?? $customerAddress->place_id;
        }

        $availableWorkerQuery = Worker::where(function ($q) use ($data) {
            $q->where('category_id', $data['category_id'])
                ->orWhereHas('serviceCategories', fn ($skillQuery) => $skillQuery->where('service_categories.id', $data['category_id']));
        })
            ->where('verification_status', 'verified')
            ->where('availability', 'available')
            ->whereHas('user', fn ($q) => $q->where('status', 'active'));

        $worker = !empty($data['worker_id'])
            ? (clone $availableWorkerQuery)->where('id', $data['worker_id'])->first()
            : (clone $availableWorkerQuery)->inRandomOrder()->first();

        if (!empty($data['worker_id']) && ! $worker) {
            return response()->json([
                'success' => false,
                'message' => 'Pekerja yang dipilih belum tersedia untuk layanan ini.',
            ], 422);
        }

        $promo          = null;
        $discountAmount = 0;
        $subtotal       = $data['total_amount'];
        $category       = ServiceCategory::find($data['category_id']);
        $promoCode      = strtoupper($data['promo_code'] ?? '');

        if ($promoCode === '' && $category && $this->isEligibleForNewUserPromo($request->user()->id, $category)) {
            $promoCode = 'NEWUSER50';
        }

        if ($promoCode !== '') {
            $candidatePromo = Promo::where('code', $promoCode)
                ->where('is_active', true)
                ->where('start_date', '<=', now())
                ->where('end_date', '>=', now())
                ->whereColumn('used_count', '<', 'quota')
                ->where('min_transaction', '<=', $subtotal)
                ->first();

            if ($candidatePromo && $this->promoAppliesToOrder($candidatePromo, $category, $request->user()->id)) {
                $promo = $candidatePromo;
                $discountAmount = $promo->discount_type === 'percentage'
                    ? min($subtotal * $promo->discount_value / 100, $promo->max_discount ?? PHP_INT_MAX)
                    : $promo->discount_value;
                $discountAmount = min($discountAmount, $subtotal);
            }
        }

        $total      = max(0, $subtotal - $discountAmount);
        $feeRate    = $data['payment_method'] === 'cash' ? 0 : 0.05;
        $fee        = round($total * $feeRate);

        if ($shouldCreatePayment && $data['payment_method'] === 'wallet' && $wallets->walletFor($request->user())->balance < $total) {
            return response()->json([
                'success' => false,
                'message' => 'Saldo HELP-IN tidak mencukupi. Silakan top up saldo terlebih dahulu.',
            ], 422);
        }

        $order = Order::create([
            'customer_id'     => $request->user()->id,
            'worker_id'       => $worker?->id,
            'category_id'     => $data['category_id'],
            'promo_id'        => $promo?->id,
            'description'     => $data['description'],
            'location'        => $data['location'],
            'location_lat'    => $data['location_lat'] ?? null,
            'location_lng'    => $data['location_lng'] ?? null,
            'place_id'        => $data['place_id'] ?? null,
            'subtotal'        => $subtotal,
            'discount_amount' => $discountAmount,
            'total_amount'    => $total,
            'platform_fee'    => $fee,
            'worker_earning'  => $total - $fee,
            'payment_method'  => $data['payment_method'],
            'status'          => 'waiting',
            'scheduled_at'    => $data['scheduled_at'] ?? null,
            'notes'           => $data['notes'] ?? null,
        ]);

        if ($promo) {
            $promo->increment('used_count');
        }

        $order->load(['worker.user','category']);
        return response()->json(['success' => true, 'order' => $order], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $order->load(['worker.user','category','transaction','review','promo']);
        return response()->json(['success' => true, 'order' => $order]);
    }

    public function cancel(Request $request, Order $order, WalletService $wallets): JsonResponse
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        if (!in_array($order->status, ['waiting','confirmed'])) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak dapat dibatalkan.'], 422);
        }

        $request->validate(['reason' => 'nullable|string|max:500']);

        DB::transaction(function () use ($order, $request, $wallets) {
            $order->update(['status' => 'cancelled', 'cancellation_reason' => $request->reason]);

            $freshOrder = $order->fresh(['customer', 'transaction']);
            $wallets->refundOrder($freshOrder, 'Refund pembatalan Pesanan #'.$freshOrder->id);

            if ($freshOrder->transaction && $freshOrder->transaction->status === 'success') {
                $freshOrder->transaction->update([
                    'status' => 'refunded',
                    'refunded_at' => now(),
                    'refund_reason' => $request->reason ?? 'Pesanan dibatalkan customer.',
                ]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Pesanan berhasil dibatalkan.']);
    }

    public function complete(Request $request, Order $order, WalletService $wallets): JsonResponse
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        if (!in_array($order->status, ['confirmed', 'on_the_way', 'in_progress', 'completed'], true)) {
            return response()->json(['success' => false, 'message' => 'Pesanan belum bisa diselesaikan.'], 422);
        }

        if ($order->status !== 'completed') {
            $order->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            $freshOrder = $order->fresh(['worker.user', 'customer']);

            if ($freshOrder->worker) {
                $freshOrder->worker->increment('total_orders');
                $freshOrder->worker->increment('total_earnings', $freshOrder->worker_earning);
                $wallets->payoutWorker($freshOrder);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Pesanan selesai.',
            'order' => $order->fresh(['worker.user', 'category']),
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = ServiceCategory::where('is_active', true)->orderBy('sort_order')->get();
        return response()->json(['success' => true, 'categories' => $categories]);
    }

    private function promoAppliesToOrder(Promo $promo, ?ServiceCategory $category, int $customerId): bool
    {
        if ($promo->code === 'NEWUSER50') {
            if (!$category || !$this->isEligibleForNewUserPromo($customerId, $category)) {
                return false;
            }
        }

        $applicableCategories = $promo->applicable_categories;
        if (!is_array($applicableCategories) || empty($applicableCategories)) {
            return true;
        }

        if (!$category) {
            return false;
        }

        $keys = collect([
            (string) $category->id,
            strtolower((string) $category->slug),
            strtolower((string) $category->name),
        ])->filter()->values()->all();

        return collect($applicableCategories)
            ->map(fn ($value) => strtolower((string) $value))
            ->intersect($keys)
            ->isNotEmpty();
    }

    private function isEligibleForNewUserPromo(int $customerId, ServiceCategory $category): bool
    {
        if ($category->slug !== 'bersih-rumah') {
            return false;
        }

        return !Order::where('customer_id', $customerId)
            ->whereHas('promo', fn ($query) => $query->where('code', 'NEWUSER50'))
            ->exists();
    }
}
