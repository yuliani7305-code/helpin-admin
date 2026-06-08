<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransPaymentGateway
{
    public function charge(Transaction $transaction, Order $order, User $user): array
    {
        $serverKey = config('payment.midtrans.server_key');

        if (!$serverKey) {
            if (app()->environment(['local', 'testing'])) {
                return $this->simulateResponse($transaction);
            }

            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $payload = $this->buildPayload($transaction, $order, $user);

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->baseUrl().'/v2/charge', $payload);

        if (!$response->successful()) {
            throw new RuntimeException($response->json('status_message') ?: 'Gagal membuat pembayaran Midtrans.');
        }

        return $this->normalizeResponse($response->json());
    }

    private function buildPayload(Transaction $transaction, Order $order, User $user): array
    {
        $payload = [
            'transaction_details' => [
                'order_id' => $transaction->transaction_number,
                'gross_amount' => (int) round($transaction->amount),
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'custom_field1' => $order->order_number,
        ];

        return match ($transaction->payment_method) {
            'bca' => $payload + [
                'payment_type' => 'bank_transfer',
                'bank_transfer' => ['bank' => 'bca'],
            ],
            'mandiri' => $payload + [
                'payment_type' => 'echannel',
                'echannel' => [
                    'bill_info1' => 'Payment for',
                    'bill_info2' => $order->order_number,
                ],
            ],
            'qris' => $payload + [
                'payment_type' => 'qris',
            ],
            'shopeepay' => $payload + [
                'payment_type' => 'shopeepay',
                'shopeepay' => [
                    'callback_url' => env('PAYMENT_CALLBACK_URL', config('app.url')),
                ],
            ],
            'ovo', 'dana' => $payload + [
                'payment_type' => 'gopay',
                'gopay' => [
                    'enable_callback' => true,
                    'callback_url' => env('PAYMENT_CALLBACK_URL', config('app.url')),
                ],
            ],
            default => $payload + [
                'payment_type' => 'gopay',
                'gopay' => [
                    'enable_callback' => true,
                    'callback_url' => env('PAYMENT_CALLBACK_URL', config('app.url')),
                ],
            ],
        };
    }

    private function normalizeResponse(array $payload): array
    {
        $actions = collect($payload['actions'] ?? []);

        return [
            'reference' => $payload['transaction_id'] ?? $payload['order_id'] ?? null,
            'gateway_status' => $payload['transaction_status'] ?? $payload['status_code'] ?? null,
            'payment_token' => $payload['token'] ?? null,
            'payment_url' => $payload['redirect_url']
                ?? $actions->firstWhere('name', 'deeplink-redirect')['url']
                ?? $actions->firstWhere('name', 'generate-qr-code')['url']
                ?? $actions->firstWhere('name', 'get-payment-code')['url']
                ?? null,
            'qr_string' => $payload['qr_string'] ?? null,
            'va_number' => $payload['va_numbers'][0]['va_number']
                ?? $payload['permata_va_number']
                ?? $payload['bill_key']
                ?? null,
            'raw_response' => $payload,
        ];
    }

    private function simulateResponse(Transaction $transaction): array
    {
        $reference = 'SIM-'.$transaction->transaction_number;
        $paymentUrl = rtrim(config('app.url'), '/').'/simulated-payment/'.$transaction->transaction_number;

        return [
            'reference' => $reference,
            'gateway_status' => 'simulated_pending',
            'payment_token' => Str::random(32),
            'payment_url' => $paymentUrl,
            'qr_string' => in_array($transaction->payment_method, ['qris', 'gopay', 'shopeepay'], true)
                ? 'SIMULATED-QR-'.$transaction->transaction_number
                : null,
            'va_number' => in_array($transaction->payment_method, ['bca', 'mandiri'], true)
                ? '8808'.str_pad((string) $transaction->id, 10, '0', STR_PAD_LEFT)
                : null,
            'raw_response' => [
                'simulated' => true,
                'payment_method' => $transaction->payment_method,
                'transaction_number' => $transaction->transaction_number,
                'amount' => $transaction->amount,
            ],
        ];
    }

    private function baseUrl(): string
    {
        return config('payment.midtrans.is_production')
            ? config('payment.midtrans.production_url')
            : config('payment.midtrans.sandbox_url');
    }
}
