<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'transaction_number' => $this->transaction_number,
            'order_id'           => $this->order_id,
            'payment_method'     => $this->payment_method,
            'gateway'            => $this->gateway,
            'amount'             => $this->amount,
            'platform_fee'       => $this->platform_fee,
            'net_amount'         => $this->net_amount,
            'status'             => $this->status,
            'gateway_status'     => $this->gateway_status,
            'status_label'       => $this->status_label,
            'payment_reference'  => $this->payment_reference,
            'payment_token'      => $this->payment_token,
            'payment_url'        => $this->payment_url,
            'qr_string'          => $this->qr_string,
            'va_number'          => $this->va_number,
            'expires_at'         => $this->expires_at?->toIso8601String(),
            'paid_at'            => $this->paid_at?->toIso8601String(),
            'refunded_at'        => $this->refunded_at?->toIso8601String(),
            'refund_reason'      => $this->refund_reason,
            'created_at'         => $this->created_at->toIso8601String(),
            'order'              => $this->whenLoaded('order', fn() => new OrderResource($this->order)),
        ];
    }
}
