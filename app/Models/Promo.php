<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Promo extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'description', 'discount_type', 'discount_value', 'max_discount',
        'min_transaction', 'quota', 'used_count', 'start_date', 'end_date',
        'is_active', 'applicable_categories',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'applicable_categories' => 'array',
        'discount_value' => 'float',
        'max_discount' => 'float',
        'min_transaction' => 'float',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getStatusAttribute(): string
    {
        if ($this->used_count >= $this->quota) return 'full';
        if ($this->end_date->isPast()) return 'expired';
        if (!$this->is_active) return 'inactive';
        return 'active';
    }

    public function getDiscountLabelAttribute(): string
    {
        if ($this->discount_type === 'percentage') {
            return $this->discount_value . '%';
        }
        return 'Flat Rp ' . number_format($this->discount_value, 0, ',', '.');
    }
}
