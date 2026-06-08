<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admins = [
            [
                'name'      => 'Super Admin',
                'email'     => 'superadmin@helpin.id',
                'password'  => Hash::make('password'),
                'role'      => 'super_admin',
                'is_active' => true,
            ],
            [
                'name'      => 'Budi Admin',
                'email'     => 'budi@helpin.id',
                'password'  => Hash::make('password'),
                'role'      => 'admin_staff',
                'is_active' => true,
            ],
            [
                'name'      => 'Tim Keuangan',
                'email'     => 'finance@helpin.id',
                'password'  => Hash::make('password'),
                'role'      => 'finance_team',
                'is_active' => true,
            ],
        ];

        foreach ($admins as $admin) {
            // Pakai create/updateOrCreate TANPA auto-cast password
            // sehingga Hash::make() di atas tidak di-hash ulang oleh Eloquent
            $existing = AdminUser::withTrashed()->where('email', $admin['email'])->first();

            if ($existing) {
                // Update dengan password baru yang benar
                $existing->forceFill($admin)->save();
            } else {
                AdminUser::create($admin);
            }
        }
    }
}
