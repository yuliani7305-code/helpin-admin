<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Worker extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'category_id', 'bio', 'location', 'location_lat', 'location_lng', 'location_updated_at', 'rating', 'total_reviews',
        'total_orders', 'total_earnings', 'verification_status',
        'availability', 'ktp_image', 'selfie_image', 'rejection_reason', 'verified_at',
    ];

    protected $casts = [
        'rating' => 'float',
        'total_earnings' => 'float',
        'location_lat' => 'float',
        'location_lng' => 'float',
        'location_updated_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function serviceCategories()
    {
        return $this->belongsToMany(
            ServiceCategory::class,
            'service_category_worker',
            'worker_id',
            'service_category_id'
        )->withTimestamps();
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function getVerificationLabelAttribute(): string
    {
        return match($this->verification_status) {
            'pending' => 'Pending',
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
            default => $this->verification_status,
        };
    }

    public function scopeVerified($query)
    {
        return $query->where('verification_status', 'verified');
    }

    public function scopePending($query)
    {
        return $query->where('verification_status', 'pending');
    }
}
