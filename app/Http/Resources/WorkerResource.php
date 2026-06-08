<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'user_id'             => $this->user_id,
            'bio'                 => $this->bio,
            'location'            => $this->location,
            'location_lat'        => $this->location_lat,
            'location_lng'        => $this->location_lng,
            'location_updated_at' => $this->location_updated_at?->toIso8601String(),
            'rating'              => $this->rating,
            'total_reviews'       => $this->total_reviews,
            'total_orders'        => $this->total_orders,
            'total_earnings'      => $this->total_earnings,
            'verification_status' => $this->verification_status,
            'verification_label'  => $this->verification_label,
            'availability'        => $this->availability,
            'verified_at'         => $this->verified_at?->toIso8601String(),
            'created_at'          => $this->created_at->toIso8601String(),
            'user'                => $this->whenLoaded('user', fn() => [
                'id'     => $this->user->id,
                'name'   => $this->user->name,
                'email'  => $this->user->email,
                'phone'  => $this->user->phone,
                'avatar' => $this->user->avatar,
            ]),
            'category' => $this->whenLoaded('category', fn() => [
                'id'    => $this->category->id,
                'name'  => $this->category->name,
                'emoji' => $this->category->emoji,
                'color' => $this->category->color,
            ]),
        ];
    }
}
