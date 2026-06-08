<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            if (!Schema::hasColumn('workers', 'location')) {
                $table->string('location')->nullable()->after('bio');
            }

            if (!Schema::hasColumn('workers', 'location_lat')) {
                $table->decimal('location_lat', 10, 7)->nullable()->after('location');
            }

            if (!Schema::hasColumn('workers', 'location_lng')) {
                $table->decimal('location_lng', 10, 7)->nullable()->after('location_lat');
            }

            if (!Schema::hasColumn('workers', 'location_updated_at')) {
                $table->timestamp('location_updated_at')->nullable()->after('location_lng');
            }
        });
    }

    public function down(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            $table->dropColumn(['location', 'location_lat', 'location_lng', 'location_updated_at']);
        });
    }
};
