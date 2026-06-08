<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    // User's transaction history
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $transactions = Transaction::where('user_id', $user->id)
            ->with(['order.category'])
            ->when($request->status, fn($q, $v) => $q->where('status', $v))
            ->latest()
            ->paginate(15);

        return response()->json(['success' => true, 'data' => $transactions]);
    }

    // Single transaction detail
    public function show(Request $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $transaction->load(['order.category', 'order.worker.user']);

        return response()->json(['success' => true, 'transaction' => $transaction]);
    }
}
