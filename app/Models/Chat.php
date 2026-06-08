<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chat extends Model
{
    protected $fillable = [
        'order_id',
        'sender_id',
        'receiver_id',
        'message',
        'attachment_url',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
        'type',
        'is_read',
    ];

    protected $casts = [
        'attachment_size' => 'integer',
        'is_read' => 'boolean',
    ];

    public function order() { return $this->belongsTo(Order::class); }
    public function sender() { return $this->belongsTo(User::class, 'sender_id'); }
    public function receiver() { return $this->belongsTo(User::class, 'receiver_id'); }
}
