<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Models\Worker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reviews = Review::where('reviewer_id', $request->user()->id)
            ->where('status', 'active')
            ->with([
                'worker.user:id,name,avatar',
                'category:id,name,emoji',
                'order:id,order_number,description,worker_id,category_id,completed_at,created_at',
            ])
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json(['success' => true, 'reviews' => $reviews]);
    }

    // Submit a review for a completed order
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id'     => 'required|exists:orders,id',
            'rating'       => 'required|integer|min:1|max:5',
            'comment'      => 'nullable|string|max:500',
            'is_anonymous' => 'boolean',
        ]);

        $user  = $request->user();
        $order = Order::where('id', $data['order_id'])
            ->where('customer_id', $user->id)
            ->where('status', 'completed')
            ->firstOrFail();

        // Only one review per order
        if (Review::where('order_id', $order->id)->exists()) {
            return response()->json(['success' => false, 'message' => 'Anda sudah memberikan ulasan untuk pesanan ini.'], 422);
        }

        if (! $order->worker_id) {
            return response()->json(['success' => false, 'message' => 'Tidak ada pekerja yang terlibat.'], 422);
        }

        $review = Review::create([
            'order_id'     => $order->id,
            'reviewer_id'  => $user->id,
            'worker_id'    => $order->worker_id,
            'category_id'  => $order->category_id,
            'rating'       => $data['rating'],
            'comment'      => $data['comment'] ?? null,
            'is_anonymous' => $data['is_anonymous'] ?? false,
            'status'       => 'active',
        ]);

        // Recalculate worker's average rating
        $worker = Worker::find($order->worker_id);
        if ($worker) {
            $avg = Review::where('worker_id', $worker->id)->where('status', 'active')->avg('rating');
            $cnt = Review::where('worker_id', $worker->id)->where('status', 'active')->count();
            $worker->update(['rating' => round($avg, 2), 'total_reviews' => $cnt]);
        }

        return response()->json(['success' => true, 'review' => $review], 201);
    }

    // Report a review (workers can report unfair reviews)
    public function report(Request $request, Review $review): JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $review->update([
            'status'        => 'reported',
            'report_reason' => $request->reason,
            'reported_at'   => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Ulasan berhasil dilaporkan, admin akan meninjau.']);
    }

    // Get reviews for a specific worker (public)
    public function workerReviews(Request $request, Worker $worker): JsonResponse
    {
        $reviews = Review::where('worker_id', $worker->id)
            ->where('status', 'active')
            ->with(['reviewer:id,name,avatar', 'category:id,name,emoji'])
            ->orderByDesc('created_at')
            ->paginate(15);

        $summary = [
            'average'     => round(Review::where('worker_id', $worker->id)->where('status', 'active')->avg('rating'), 2),
            'total'       => Review::where('worker_id', $worker->id)->where('status', 'active')->count(),
            'breakdown'   => [],
        ];

        for ($i = 5; $i >= 1; $i--) {
            $summary['breakdown'][$i] = Review::where('worker_id', $worker->id)
                ->where('status', 'active')
                ->where('rating', $i)
                ->count();
        }

        return response()->json(['success' => true, 'summary' => $summary, 'reviews' => $reviews]);
    }
}
