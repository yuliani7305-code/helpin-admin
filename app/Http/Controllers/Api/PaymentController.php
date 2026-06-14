<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\Payments\MidtransPaymentGateway;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

class PaymentController extends Controller
{
    public function methods(): JsonResponse
    {
        $methods = collect(config('payment.methods'))
            ->filter(fn ($method) => (bool) ($method['enabled'] ?? true))
            ->map(fn ($method, $code) => [
                'code' => $code,
                'label' => $method['label'],
                'type' => $method['type'],
            ])
            ->values();

        return response()->json(['success' => true, 'methods' => $methods]);
    }

    public function create(
        Request $request,
        Order $order,
        MidtransPaymentGateway $gateway,
        WalletService $wallets,
    ): JsonResponse
    {
        $this->authorizeCustomer($request, $order);

        $enabledMethods = collect(config('payment.methods'))
            ->filter(fn ($method) => (bool) ($method['enabled'] ?? true))
            ->keys()
            ->all();

        $data = $request->validate([
            'payment_method' => ['nullable', Rule::in($enabledMethods)],
        ]);

        $paymentMethod = $data['payment_method'] ?? $order->payment_method;
        $isOnoPayPayment = $paymentMethod === 'wallet' && $request->input('provider') === 'onopay';

        if (!in_array($order->status, ['waiting', 'confirmed'], true)) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak dapat dibuatkan pembayaran.'], 422);
        }

        try {
            $transaction = DB::transaction(function () use ($order, $paymentMethod, $isOnoPayPayment, $request, $gateway, $wallets) {
                $order->update(['payment_method' => $paymentMethod]);

                $transaction = Transaction::firstOrNew(['order_id' => $order->id]);

                if ($transaction->exists && $transaction->status === 'success') {
                    return $transaction;
                }

                $transaction->fill([
                    'user_id' => $order->customer_id,
                    'worker_id' => $order->worker_id,
                    'payment_method' => $paymentMethod,
                    'gateway' => $paymentMethod === 'cash' ? 'cash' : config('payment.gateway'),
                    'amount' => $order->total_amount,
                    'platform_fee' => $order->platform_fee,
                    'net_amount' => $order->worker_earning,
                    'status' => 'pending',
                    'expires_at' => now()->addMinutes(config('payment.expiry_minutes')),
                ]);

                $transaction->save();

                if ($paymentMethod === 'cash') {
                    $transaction->update([
                        'gateway_status' => 'waiting_cash_collection',
                        'payment_reference' => 'CASH-'.$order->order_number,
                        'payment_payload' => [
                            'instruction' => 'Bayar tunai kepada pekerja setelah layanan selesai.',
                        ],
                    ]);

                    return $transaction;
                }

                if ($paymentMethod === 'wallet') {
                    if ($isOnoPayPayment) {
                        $transaction->update([
                            'gateway' => 'onopay',
                            'status' => 'success',
                            'gateway_status' => 'paid_by_onopay',
                            'payment_reference' => $request->input('provider_transaction_id', 'ONOPAY-'.$order->order_number),
                            'paid_at' => now(),
                            'payment_payload' => [
                                'provider' => 'onopay',
                                'provider_transaction_id' => $request->input('provider_transaction_id'),
                                'provider_amount' => $request->input('provider_amount'),
                                'payer_phone' => $request->input('payer_phone'),
                                'receiver_phone' => $request->input('receiver_phone'),
                            ],
                        ]);

                        if ($order->status === 'waiting') {
                            $order->update(['status' => 'confirmed']);
                        }

                        return $transaction;
                    }

                    $walletLedger = $wallets->payOrder($order->fresh(['customer', 'worker.user']));

                    $transaction->update([
                        'gateway' => 'wallet',
                        'status' => 'success',
                        'gateway_status' => 'paid_by_wallet',
                        'payment_reference' => 'WALLET-'.$walletLedger->id,
                        'paid_at' => now(),
                        'payment_payload' => [
                            'wallet_transaction_id' => $walletLedger->id,
                            'balance_after' => $walletLedger->balance_after,
                        ],
                    ]);

                    if ($order->status === 'waiting') {
                        $order->update(['status' => 'confirmed']);
                    }

                    return $transaction;
                }

                $charge = $gateway->charge($transaction, $order, $order->customer);

                $transaction->update([
                    'gateway_status' => $charge['gateway_status'],
                    'payment_reference' => $charge['reference'],
                    'payment_token' => $charge['payment_token'],
                    'payment_url' => $charge['payment_url'],
                    'qr_string' => $charge['qr_string'],
                    'va_number' => $charge['va_number'],
                    'raw_response' => $charge['raw_response'],
                ]);

                return $transaction;
            });
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'transaction' => new TransactionResource($transaction->fresh('order.category')),
        ], 201);
    }

    public function status(Request $request, Order $order): JsonResponse
    {
        $this->authorizeCustomer($request, $order);

        $transaction = $order->transaction()->with('order.category')->first();

        return response()->json([
            'success' => true,
            'transaction' => $transaction ? new TransactionResource($transaction) : null,
        ]);
    }

    public function midtransWebhook(Request $request): JsonResponse
    {
        $payload = $request->all();

        if (!$this->validSignature($payload)) {
            return response()->json(['success' => false, 'message' => 'Invalid signature.'], 403);
        }

        $transaction = Transaction::where('transaction_number', $payload['order_id'] ?? null)->first();

        if (!$transaction) {
            Log::warning('Midtrans webhook transaction not found.', $payload);
            return response()->json(['success' => false, 'message' => 'Transaction not found.'], 404);
        }

        $status = $this->mapMidtransStatus($payload['transaction_status'] ?? null, $payload['fraud_status'] ?? null);

        $transaction->update([
            'status' => $status,
            'gateway_status' => $payload['transaction_status'] ?? null,
            'payment_reference' => $payload['transaction_id'] ?? $transaction->payment_reference,
            'paid_at' => $status === 'success' ? now() : $transaction->paid_at,
            'refunded_at' => $status === 'refunded' ? now() : $transaction->refunded_at,
            'raw_response' => array_merge($transaction->raw_response ?? [], ['webhook' => $payload]),
        ]);

        if ($status === 'success' && $transaction->order?->status === 'waiting') {
            $transaction->order->update(['status' => 'confirmed']);
        }

        return response()->json(['success' => true]);
    }

    private function authorizeCustomer(Request $request, Order $order): void
    {
        abort_if($order->customer_id !== $request->user()->id, 403, 'Unauthorized.');
    }

    private function validSignature(array $payload): bool
    {
        $serverKey = config('payment.midtrans.server_key');

        if (!$serverKey) {
            return true;
        }

        if (empty($payload['signature_key'])) {
            return false;
        }

        $signature = hash(
            'sha512',
            ($payload['order_id'] ?? '').
            ($payload['status_code'] ?? '').
            ($payload['gross_amount'] ?? '').
            $serverKey
        );

        return hash_equals($signature, $payload['signature_key']);
    }

    private function mapMidtransStatus(?string $transactionStatus, ?string $fraudStatus): string
    {
        return match ($transactionStatus) {
            'capture' => $fraudStatus === 'challenge' ? 'pending' : 'success',
            'settlement' => 'success',
            'refund', 'partial_refund' => 'refunded',
            'deny', 'cancel', 'expire', 'failure' => 'failed',
            default => 'pending',
        };
    }
}
