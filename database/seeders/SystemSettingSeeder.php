<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // General
            ['key' => 'app_name',           'value' => 'HELP-IN',                    'group' => 'general',  'type' => 'string',  'label' => 'Nama Aplikasi'],
            ['key' => 'app_tagline',        'value' => 'Butuh Bantuan? Kami Siap!',  'group' => 'general',  'type' => 'string',  'label' => 'Tagline'],
            ['key' => 'support_email',      'value' => 'support@helpin.id',          'group' => 'general',  'type' => 'string',  'label' => 'Email Support'],
            ['key' => 'support_phone',      'value' => '+62811000000',               'group' => 'general',  'type' => 'string',  'label' => 'Telepon Support'],
            ['key' => 'office_address',     'value' => 'Jl. Sudirman No. 1, Jakarta','group' => 'general',  'type' => 'text',    'label' => 'Alamat Kantor'],
            ['key' => 'timezone',           'value' => 'Asia/Jakarta',               'group' => 'general',  'type' => 'string',  'label' => 'Zona Waktu'],
            ['key' => 'currency',           'value' => 'IDR',                        'group' => 'general',  'type' => 'string',  'label' => 'Mata Uang'],
            // Fee
            ['key' => 'platform_fee_pct',   'value' => '5',                          'group' => 'fee',      'type' => 'number',  'label' => 'Fee Aplikasi (%)'],
            ['key' => 'fee_min',            'value' => '2000',                       'group' => 'fee',      'type' => 'number',  'label' => 'Fee Minimum (Rp)'],
            ['key' => 'fee_max',            'value' => '50000',                      'group' => 'fee',      'type' => 'number',  'label' => 'Fee Maksimum (Rp)'],
            ['key' => 'fee_cash',           'value' => '0',                          'group' => 'fee',      'type' => 'number',  'label' => 'Fee Cash (%)'],
            // Payment
            ['key' => 'payment_gopay',      'value' => '1',                          'group' => 'payment',  'type' => 'boolean', 'label' => 'GoPay'],
            ['key' => 'payment_ovo',        'value' => '1',                          'group' => 'payment',  'type' => 'boolean', 'label' => 'OVO'],
            ['key' => 'payment_dana',       'value' => '1',                          'group' => 'payment',  'type' => 'boolean', 'label' => 'DANA'],
            ['key' => 'payment_qris',       'value' => '1',                          'group' => 'payment',  'type' => 'boolean', 'label' => 'QRIS'],
            ['key' => 'payment_cash',       'value' => '1',                          'group' => 'payment',  'type' => 'boolean', 'label' => 'Cash'],
            // Security
            ['key' => 'max_login_attempts', 'value' => '5',                          'group' => 'security', 'type' => 'number',  'label' => 'Maks. Percobaan Login'],
            ['key' => 'session_lifetime',   'value' => '120',                        'group' => 'security', 'type' => 'number',  'label' => 'Durasi Sesi (menit)'],
        ];

        foreach ($settings as $s) {
            SystemSetting::updateOrCreate(['key' => $s['key']], $s);
        }
    }
}
