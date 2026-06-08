<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $statusMap = [
            'completed'   => 'success',
            'in_progress' => 'pending',
            'cancelled'   => 'refunded',
            'waiting'     => 'pending',
            'confirmed'   => 'pending',
        ];

        Order::with(['customer', 'worker'])->each(function ($order) use ($statusMap) {
            $txStatus = $statusMap[$order->status] ?? 'success';

            Transaction::create([
                'transaction_number' => 'TRX-' . str_pad($order->id, 6, '0', STR_PAD_LEFT),
                'order_id'           => $order->id,
                'user_id'            => $order->customer_id,
                'worker_id'          => $order->worker_id,
                'payment_method'     => $order->payment_method,
                'amount'             => $order->total_amount,
                'platform_fee'       => $order->platform_fee,
                'net_amount'         => $order->worker_earning,
                'status'             => $txStatus,
                'paid_at'            => $txStatus === 'success' ? $order->created_at : null,
                'created_at'         => $order->created_at,
                'updated_at'         => $order->updated_at,
            ]);
        });
    }
}
