<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AdminUser;
use Illuminate\Database\Seeder;

class ActivityLogSeeder extends Seeder
{
    public function run(): void
    {
        $admin = AdminUser::first();

        $logs = [
            ['action'=>'user.register',    'description'=>'Pengguna baru mendaftar: Dewi Kusuma',        'type'=>'success', 'minutes'=>2],
            ['action'=>'order.confirm',    'description'=>'Pesanan #ORD-0001 dikonfirmasi',              'type'=>'info',    'minutes'=>5],
            ['action'=>'worker.verify',    'description'=>'Pekerja Reza F. mengajukan verifikasi',       'type'=>'warning', 'minutes'=>12],
            ['action'=>'order.cancel',     'description'=>'Pesanan #ORD-0005 dibatalkan',               'type'=>'error',   'minutes'=>60],
            ['action'=>'transaction.in',   'description'=>'Transaksi Rp 250.000 masuk (Siti Rahayu)',   'type'=>'success', 'minutes'=>120],
            ['action'=>'promo.create',     'description'=>'Promo baru HELPIN20 dibuat',                 'type'=>'info',    'minutes'=>180],
            ['action'=>'user.block',       'description'=>'Pengguna diblokir oleh admin',               'type'=>'warning', 'minutes'=>240],
            ['action'=>'review.report',    'description'=>'Ulasan dilaporkan dan ditinjau admin',        'type'=>'warning', 'minutes'=>300],
        ];

        foreach ($logs as $l) {
            ActivityLog::create([
                'user_id'     => $admin?->id,
                'action'      => $l['action'],
                'description' => $l['description'],
                'type'        => $l['type'],
                'ip_address'  => '127.0.0.1',
                'created_at'  => now()->subMinutes($l['minutes']),
                'updated_at'  => now()->subMinutes($l['minutes']),
            ]);
        }
    }
}
