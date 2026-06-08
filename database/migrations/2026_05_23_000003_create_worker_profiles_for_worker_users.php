<?php

use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $categoryId = ServiceCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->value('id');

        User::whereIn('role', ['worker', 'both'])
            ->whereDoesntHave('worker')
            ->chunkById(100, function ($users) use ($categoryId) {
                foreach ($users as $user) {
                    Worker::create([
                        'user_id' => $user->id,
                        'category_id' => $categoryId,
                        'verification_status' => 'pending',
                        'availability' => 'available',
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Data backfill is intentionally kept to avoid deleting real worker profiles.
    }
};
