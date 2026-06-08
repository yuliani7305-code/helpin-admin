<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function __construct(private readonly WalletService $wallets)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $wallet = $this->wallets->walletFor($request->user());
        $transactions = $wallet->transactions()
            ->latest()
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'wallet' => [
                'id' => $wallet->id,
                'balance' => $wallet->balance,
                'currency' => 'IDR',
            ],
            'transactions' => $transactions,
        ]);
    }

    public function topUp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:10000|max:5000000',
            'note' => 'nullable|string|max:255',
        ]);

        $ledger = DB::transaction(function () use ($request, $data) {
            return $this->wallets->topUp(
                $request->user(),
                (float) $data['amount'],
                $data['note'] ?? null,
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Top up saldo berhasil.',
            'wallet' => [
                'balance' => $ledger->balance_after,
                'currency' => 'IDR',
            ],
            'transaction' => $ledger,
        ], 201);
    }

    public function transactions(Request $request): JsonResponse
    {
        $wallet = $this->wallets->walletFor($request->user());
        $transactions = $wallet->transactions()
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $transactions,
        ]);
    }
}
