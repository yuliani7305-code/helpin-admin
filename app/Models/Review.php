<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Review extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_id', 'reviewer_id', 'worker_id', 'category_id',
        'rating', 'comment', 'is_anonymous', 'status', 'report_reason', 'reported_at',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
        'reported_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class);
    }
}
