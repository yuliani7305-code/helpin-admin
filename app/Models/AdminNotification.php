<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $table = 'admin_notifications';

    protected $fillable = [
        'title', 'message', 'target', 'target_ids', 'sent_by', 'sent_at',
    ];

    protected $casts = [
        'target_ids' => 'array',
        'sent_at'    => 'datetime',
    ];

    public function sentBy()
    {
        return $this->belongsTo(AdminUser::class, 'sent_by');
    }

    public function getTargetLabelAttribute(): string
    {
        return match($this->target) {
            'all'      => 'Semua Pengguna',
            'customers'=> 'Pelanggan',
            'workers'  => 'Pekerja',
            'specific' => 'Pengguna Tertentu',
            default    => $this->target,
        };
    }
}
