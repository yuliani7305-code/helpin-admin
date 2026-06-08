<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Jalankan seeder ini jika login gagal karena double-hash issue:
 *   php artisan db:seed --class=ResetAdminPasswordSeeder
 */
class ResetAdminPasswordSeeder extends Seeder
{
    public function run(): void
    {
        $hash = Hash::make('password');

        // Update langsung via DB query builder (bypass semua Eloquent casting)
        $updated = DB::table('admin_users')->update(['password' => $hash]);

        $this->command->info("✅ {$updated} akun admin berhasil direset.");
        $this->command->line('');
        $this->command->line('Silakan login dengan:');
        $this->command->line('  superadmin@helpin.id / password');
        $this->command->line('  budi@helpin.id       / password');
        $this->command->line('  finance@helpin.id    / password');
        $this->command->warn('⚠️  Segera ganti password setelah login!');
    }
}
