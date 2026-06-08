<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'google_id')) {
                $table->string('google_id')->nullable()->unique()->after('id');
            }

            if (!Schema::hasColumn('users', 'auth_provider')) {
                $table->string('auth_provider')->default('email')->after('password');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'location_lat')) {
                $table->decimal('location_lat', 10, 7)->nullable()->after('location');
            }

            if (!Schema::hasColumn('orders', 'location_lng')) {
                $table->decimal('location_lng', 10, 7)->nullable()->after('location_lat');
            }

            if (!Schema::hasColumn('orders', 'place_id')) {
                $table->string('place_id')->nullable()->after('location_lng');
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'gateway')) {
                $table->string('gateway')->default('cash')->after('payment_method');
            }

            if (!Schema::hasColumn('transactions', 'gateway_status')) {
                $table->string('gateway_status')->nullable()->after('status');
            }

            if (!Schema::hasColumn('transactions', 'payment_token')) {
                $table->text('payment_token')->nullable()->after('payment_reference');
            }

            if (!Schema::hasColumn('transactions', 'payment_url')) {
                $table->text('payment_url')->nullable()->after('payment_token');
            }

            if (!Schema::hasColumn('transactions', 'qr_string')) {
                $table->longText('qr_string')->nullable()->after('payment_url');
            }

            if (!Schema::hasColumn('transactions', 'va_number')) {
                $table->string('va_number')->nullable()->after('qr_string');
            }

            if (!Schema::hasColumn('transactions', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('va_number');
            }

            if (!Schema::hasColumn('transactions', 'payment_payload')) {
                $table->json('payment_payload')->nullable()->after('refund_reason');
            }

            if (!Schema::hasColumn('transactions', 'raw_response')) {
                $table->json('raw_response')->nullable()->after('payment_payload');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'gateway',
                'gateway_status',
                'payment_token',
                'payment_url',
                'qr_string',
                'va_number',
                'expires_at',
                'payment_payload',
                'raw_response',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['location_lat', 'location_lng', 'place_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['google_id', 'auth_provider']);
        });
    }
};
