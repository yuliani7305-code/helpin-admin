<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'order_number'        => $this->order_number,
            'description'         => $this->description,
            'location'            => $this->location,
            'location_lat'        => $this->location_lat,
            'location_lng'        => $this->location_lng,
            'place_id'            => $this->place_id,
            'notes'               => $this->notes,
            'subtotal'            => $this->subtotal,
            'discount_amount'     => $this->discount_amount,
            'total_amount'        => $this->total_amount,
            'platform_fee'        => $this->platform_fee,
            'worker_earning'      => $this->worker_earning,
            'payment_method'      => $this->payment_method,
            'payment_method_label'=> $this->payment_method_label,
            'status'              => $this->status,
            'status_label'        => $this->status_label,
            'cancellation_reason' => $this->cancellation_reason,
            'scheduled_at'        => $this->scheduled_at?->toIso8601String(),
            'started_at'          => $this->started_at?->toIso8601String(),
            'completed_at'        => $this->completed_at?->toIso8601String(),
            'created_at'          => $this->created_at->toIso8601String(),
            'updated_at'          => $this->updated_at->toIso8601String(),
            'customer'            => $this->whenLoaded('customer', fn() => new UserResource($this->customer)),
            'worker'              => $this->whenLoaded('worker', fn() => new WorkerResource($this->worker)),
            'category'            => $this->whenLoaded('category', fn() => [
                'id'    => $this->category->id,
                'name'  => $this->category->name,
                'emoji' => $this->category->emoji,
            ]),
            'promo'               => $this->whenLoaded('promo', fn() => $this->promo ? [
                'code'        => $this->promo->code,
                'description' => $this->promo->description,
            ] : null),
            'transaction'         => $this->whenLoaded('transaction'),
            'review'              => $this->whenLoaded('review'),
        ];
    }
}
