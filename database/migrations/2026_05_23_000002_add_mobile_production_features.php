<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chats', function (Blueprint $table) {
            if (!Schema::hasColumn('chats', 'attachment_url')) {
                $table->text('attachment_url')->nullable()->after('message');
            }

            if (!Schema::hasColumn('chats', 'attachment_name')) {
                $table->string('attachment_name')->nullable()->after('attachment_url');
            }

            if (!Schema::hasColumn('chats', 'attachment_mime')) {
                $table->string('attachment_mime')->nullable()->after('attachment_name');
            }

            if (!Schema::hasColumn('chats', 'attachment_size')) {
                $table->unsignedBigInteger('attachment_size')->nullable()->after('attachment_mime');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE chats MODIFY type VARCHAR(20) NOT NULL DEFAULT 'text'");
        }

        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token', 512);
            $table->string('platform', 20)->nullable();
            $table->string('device_name')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->unique('token', 'device_tokens_token_unique');
        });

        Schema::create('order_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('worker_id')->nullable()->constrained('workers')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('accuracy', 8, 2)->nullable();
            $table->decimal('heading', 8, 2)->nullable();
            $table->decimal('speed', 8, 2)->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['order_id', 'recorded_at']);
            $table->index(['worker_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_locations');
        Schema::dropIfExists('device_tokens');

        Schema::table('chats', function (Blueprint $table) {
            $table->dropColumn([
                'attachment_url',
                'attachment_name',
                'attachment_mime',
                'attachment_size',
            ]);
        });
    }
};
