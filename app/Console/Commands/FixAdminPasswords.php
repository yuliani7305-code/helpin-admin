<?php

namespace App\Console\Commands;

use App\Models\AdminUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class FixAdminPasswords extends Command
{
    protected $signature   = 'helpin:fix-passwords';
    protected $description = 'Reset semua password admin ke "password" (fix double-hash issue)';

    public function handle(): int
    {
        $this->info('Memperbaiki password admin yang double-hash...');

        $admins = AdminUser::withTrashed()->get();

        foreach ($admins as $admin) {
            // forceFill bypass Eloquent casting, langsung simpan hash yang benar
            $admin->forceFill([
                'password' => Hash::make('password'),
            ])->save();

            $this->line("  ✅ {$admin->email} → password direset ke 'password'");
        }

        $this->newLine();
        $this->info('Selesai! Semua admin bisa login dengan password: password');
        $this->warn('⚠️  Segera ganti password setelah login!');

        return self::SUCCESS;
    }
}
