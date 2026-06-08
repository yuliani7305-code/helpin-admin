<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Bersih Rumah',    'slug' => 'bersih-rumah',    'emoji' => '🧹', 'color' => '#2563EB', 'sort_order' => 1],
            ['name' => 'Angkat Barang',   'slug' => 'angkat-barang',   'emoji' => '📦', 'color' => '#D97706', 'sort_order' => 2],
            ['name' => 'Antar Barang',    'slug' => 'antar-barang',    'emoji' => '🛵', 'color' => '#16A34A', 'sort_order' => 3],
            ['name' => 'Antar User',      'slug' => 'antar-user',      'emoji' => '🚗', 'color' => '#0891B2', 'sort_order' => 4],
            ['name' => 'Desain',          'slug' => 'desain',          'emoji' => '🎨', 'color' => '#7C3AED', 'sort_order' => 5],
            ['name' => 'Edit Video',      'slug' => 'edit-video',      'emoji' => '🎬', 'color' => '#DC2626', 'sort_order' => 6],
            ['name' => 'Mengajar',        'slug' => 'mengajar',        'emoji' => '📚', 'color' => '#EA580C', 'sort_order' => 7],
            ['name' => 'Ngerjakan Tugas', 'slug' => 'ngerjakan-tugas', 'emoji' => '📝', 'color' => '#0F766E', 'sort_order' => 8],
        ];

        foreach ($categories as $cat) {
            ServiceCategory::updateOrCreate(['slug' => $cat['slug']], array_merge($cat, ['is_active' => true]));
        }
    }
}
