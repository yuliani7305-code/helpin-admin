<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdminUser extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'admin_users';

    protected $fillable = [
        'name', 'email', 'password', 'role', 'avatar', 'is_active', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    /**
     * PENTING: Jangan cast password => 'hashed' di sini.
     * Seeder sudah manual Hash::make(), jika di-cast akan double-hash
     * dan Hash::check() akan selalu gagal (login tidak bisa masuk).
     */
    protected $casts = [
        'is_active'     => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function getRoleLabelAttribute(): string
    {
        return match($this->role) {
            'super_admin'  => 'Super Admin',
            'admin_staff'  => 'Admin Staff',
            'finance_team' => 'Finance Team',
            default        => $this->role,
        };
    }

    public function getInitialsAttribute(): string
    {
        $words = explode(' ', $this->name);
        return strtoupper(
            substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : '')
        );
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }
}
