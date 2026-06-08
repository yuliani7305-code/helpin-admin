<?php

namespace Database\Seeders;

use App\Models\Promo;
use Illuminate\Database\Seeder;

class PromoSeeder extends Seeder
{
    public function run(): void
    {
        $promos = [
            ['code'=>'NEWUSER50','description'=>'Diskon 50% Bersih Rumah untuk pengguna baru','discount_type'=>'percentage','discount_value'=>50,'max_discount'=>100000,'min_transaction'=>0,'quota'=>1000,'used_count'=>0,'start_date'=>'2026-06-01','end_date'=>'2026-12-31','is_active'=>true,'applicable_categories'=>['bersih-rumah']],
            ['code'=>'HELPIN20',  'description'=>'Diskon Pengguna Baru',       'discount_type'=>'percentage','discount_value'=>20,'max_discount'=>50000,'min_transaction'=>50000,  'quota'=>1000,'used_count'=>342, 'start_date'=>'2026-05-01','end_date'=>'2026-05-31','is_active'=>true],
            ['code'=>'BERSIH30',  'description'=>'Promo Bersih Rumah',         'discount_type'=>'percentage','discount_value'=>30,'max_discount'=>75000,'min_transaction'=>75000,  'quota'=>500, 'used_count'=>128, 'start_date'=>'2026-05-01','end_date'=>'2026-05-15','is_active'=>true],
            ['code'=>'DESAIN50K', 'description'=>'Potongan Layanan Desain',    'discount_type'=>'flat',      'discount_value'=>50000,'max_discount'=>null,'min_transaction'=>200000,'quota'=>200, 'used_count'=>89,  'start_date'=>'2026-05-01','end_date'=>'2026-05-10','is_active'=>true],
            ['code'=>'LEBARAN25', 'description'=>'Promo Lebaran',              'discount_type'=>'percentage','discount_value'=>25,'max_discount'=>100000,'min_transaction'=>100000,'quota'=>2000,'used_count'=>2000,'start_date'=>'2026-04-01','end_date'=>'2026-04-10','is_active'=>false],
            ['code'=>'APRIL10',   'description'=>'Diskon April',               'discount_type'=>'percentage','discount_value'=>10,'max_discount'=>30000,'min_transaction'=>30000,  'quota'=>300, 'used_count'=>300, 'start_date'=>'2026-04-01','end_date'=>'2026-04-30','is_active'=>false],
        ];

        foreach ($promos as $p) {
            $promo = Promo::withTrashed()->where('code', $p['code'])->first();

            if ($promo) {
                unset($p['used_count']);
                $promo->restore();
                $promo->update($p);
                continue;
            }

            Promo::create($p);
        }
    }
}
