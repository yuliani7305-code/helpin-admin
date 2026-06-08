<?php

use App\Models\Worker;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_category_worker', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained('workers')->cascadeOnDelete();
            $table->foreignId('service_category_id')->constrained('service_categories')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['worker_id', 'service_category_id'], 'worker_category_unique');
        });

        Worker::whereNotNull('category_id')
            ->chunkById(100, function ($workers) {
                foreach ($workers as $worker) {
                    $worker->serviceCategories()->syncWithoutDetaching([$worker->category_id]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_category_worker');
    }
};
