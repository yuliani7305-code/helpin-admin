<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            ServiceCategorySeeder::class,
            SystemSettingSeeder::class,
            UserSeeder::class,
            WorkerSeeder::class,
            PromoSeeder::class,
            OrderSeeder::class,
            TransactionSeeder::class,
            ReviewSeeder::class,
            ActivityLogSeeder::class,
        ]);
    }
}
