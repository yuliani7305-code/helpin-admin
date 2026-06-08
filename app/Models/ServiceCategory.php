<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    protected $fillable = ['name', 'slug', 'emoji', 'color', 'description', 'sort_order', 'is_active'];

    public function workers()
    {
        return $this->hasMany(Worker::class, 'category_id');
    }

    public function skilledWorkers()
    {
        return $this->belongsToMany(
            Worker::class,
            'service_category_worker',
            'service_category_id',
            'worker_id'
        )->withTimestamps();
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'category_id');
    }
}
