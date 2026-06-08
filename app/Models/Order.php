<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_number', 'customer_id', 'worker_id', 'category_id', 'promo_id',
        'description', 'location', 'location_lat', 'location_lng', 'place_id',
        'subtotal', 'discount_amount', 'total_amount',
        'platform_fee', 'worker_earning', 'payment_method', 'status',
        'cancellation_reason', 'notes', 'scheduled_at', 'started_at', 'completed_at',
    ];

    protected $casts = [
        'subtotal' => 'float',
        'discount_amount' => 'float',
        'total_amount' => 'float',
        'platform_fee' => 'float',
        'worker_earning' => 'float',
        'location_lat' => 'float',
        'location_lng' => 'float',
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class);
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function chats()
    {
        return $this->hasMany(Chat::class);
    }

    public function locations()
    {
        return $this->hasMany(OrderLocation::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'waiting' => 'Menunggu',
            'confirmed' => 'Dikonfirmasi',
            'on_the_way' => 'Dalam Perjalanan',
            'in_progress' => 'Dikerjakan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => $this->status,
        };
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match($this->payment_method) {
            'gopay' => 'GoPay',
            'ovo' => 'OVO',
            'dana' => 'DANA',
            'qris' => 'QRIS',
            'bca' => 'BCA',
            'mandiri' => 'Mandiri',
            'shopeepay' => 'ShopeePay',
            'wallet' => 'Saldo HELP-IN',
            'cash' => 'Cash',
            default => $this->payment_method,
        };
    }

    protected static function booted(): void
    {
        static::creating(function ($order) {
            if (!$order->order_number) {
                $order->order_number = 'ORD-' . str_pad(
                    Order::withTrashed()->count() + 1, 4, '0', STR_PAD_LEFT
                );
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['confirmed', 'on_the_way', 'in_progress']);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('created_at', now()->month)
                     ->whereYear('created_at', now()->year);
    }
}
