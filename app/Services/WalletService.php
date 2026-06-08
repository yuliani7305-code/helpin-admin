<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use RuntimeException;

class WalletService
{
    public function walletFor(User|int $user): Wallet
    {
        $userId = $user instanceof User ? $user->id : $user;

        return Wallet::firstOrCreate(['user_id' => $userId], ['balance' => 0]);
    }

    public function topUp(User $user, float $amount, ?string $description = null): WalletTransaction
    {
        return $this->credit(
            user: $user,
            amount: $amount,
            type: 'topup',
            description: $description ?? 'Top up Saldo HELP-IN',
        );
    }

    public function payOrder(Order $order): WalletTransaction
    {
        if ($this->hasLedger($order->customer_id, 'payment', Order::class, $order->id)) {
            return WalletTransaction::where('user_id', $order->customer_id)
                ->where('type', 'payment')
                ->where('reference_type', Order::class)
                ->where('reference_id', $order->id)
                ->latest()
                ->firstOrFail();
        }

        return $this->debit(
            user: $order->customer,
            amount: $order->total_amount,
            type: 'payment',
            description: 'Pembayaran Pesanan #'.$order->id,
            referenceType: Order::class,
            referenceId: $order->id,
            meta: ['order_number' => $order->order_number],
        );
    }

    public function refundOrder(Order $order, ?string $reason = null): ?WalletTransaction
    {
        if ($order->payment_method !== 'wallet') {
            return null;
        }

        if (! $this->hasLedger($order->customer_id, 'payment', Order::class, $order->id)) {
            return null;
        }

        if ($this->hasLedger($order->customer_id, 'refund', Order::class, $order->id)) {
            return null;
        }

        return $this->credit(
            user: $order->customer,
            amount: $order->total_amount,
            type: 'refund',
            description: $reason ?? 'Refund Pesanan #'.$order->id,
            referenceType: Order::class,
            referenceId: $order->id,
            meta: ['order_number' => $order->order_number],
        );
    }

    public function payoutWorker(Order $order): ?WalletTransaction
    {
        $workerUser = $order->worker?->user;
        if (! $workerUser || $order->worker_earning <= 0) {
            return null;
        }

        if ($this->hasLedger($workerUser->id, 'payout', Order::class, $order->id)) {
            return null;
        }

        return $this->credit(
            user: $workerUser,
            amount: $order->worker_earning,
            type: 'payout',
            description: 'Pendapatan Pesanan #'.$order->id,
            referenceType: Order::class,
            referenceId: $order->id,
            meta: ['order_number' => $order->order_number],
        );
    }

    public function credit(
        User $user,
        float $amount,
        string $type,
        ?string $description = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?array $meta = null,
    ): WalletTransaction {
        return $this->record($user, $amount, 'credit', $type, $description, $referenceType, $referenceId, $meta);
    }

    public function debit(
        User $user,
        float $amount,
        string $type,
        ?string $description = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?array $meta = null,
    ): WalletTransaction {
        return $this->record($user, $amount, 'debit', $type, $description, $referenceType, $referenceId, $meta);
    }

    private function record(
        User $user,
        float $amount,
        string $direction,
        string $type,
        ?string $description,
        ?string $referenceType,
        ?int $referenceId,
        ?array $meta,
    ): WalletTransaction {
        if ($amount <= 0) {
            throw new RuntimeException('Nominal saldo harus lebih dari Rp 0.');
        }

        $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
        if (! $wallet) {
            $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 0]);
            $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
        }

        $nextBalance = $direction === 'credit'
            ? $wallet->balance + $amount
            : $wallet->balance - $amount;

        if ($nextBalance < 0) {
            throw new RuntimeException('Saldo HELP-IN tidak mencukupi.');
        }

        $wallet->update(['balance' => $nextBalance]);

        return WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'type' => $type,
            'direction' => $direction,
            'amount' => $amount,
            'balance_after' => $nextBalance,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'meta' => $meta,
        ]);
    }

    private function hasLedger(int $userId, string $type, string $referenceType, int $referenceId): bool
    {
        return WalletTransaction::where('user_id', $userId)
            ->where('type', $type)
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->exists();
    }
}
