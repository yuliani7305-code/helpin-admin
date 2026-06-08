<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_number', 'order_id', 'user_id', 'worker_id',
        'payment_method', 'gateway', 'amount', 'platform_fee', 'net_amount',
        'status', 'gateway_status', 'payment_reference', 'payment_token', 'payment_url',
        'qr_string', 'va_number', 'expires_at', 'paid_at', 'refunded_at', 'refund_reason',
        'payment_payload', 'raw_response',
    ];

    protected $casts = [
        'amount' => 'float',
        'platform_fee' => 'float',
        'net_amount' => 'float',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
        'payment_payload' => 'array',
        'raw_response' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending' => 'Pending',
            'success' => 'Sukses',
            'refunded' => 'Refund',
            'failed' => 'Gagal',
            default => $this->status,
        };
    }

    protected static function booted(): void
    {
        static::creating(function ($trx) {
            if (!$trx->transaction_number) {
                $trx->transaction_number = 'TRX-' . str_pad(
                    Transaction::count() + 1, 6, '0', STR_PAD_LEFT
                );
            }
        });
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('created_at', now()->month)
                     ->whereYear('created_at', now()->year);
    }

    public function scopeSuccess($query)
    {
        return $query->where('status', 'success');
    }
}
