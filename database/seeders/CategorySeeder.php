<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Bút viết',          'slug' => 'but-viet',          'status' => 'active'],
            ['name' => 'Vở & Sổ tay',       'slug' => 'vo-so-tay',         'status' => 'active'],
            ['name' => 'Giấy in & Photo',   'slug' => 'giay-in-photo',     'status' => 'active'],
            ['name' => 'Dụng cụ học tập',   'slug' => 'dung-cu-hoc-tap',   'status' => 'active'],
            ['name' => 'Đồ dùng văn phòng', 'slug' => 'do-dung-van-phong', 'status' => 'active'],
            ['name' => 'Balo & Túi',        'slug' => 'balo-tui',          'status' => 'active'],
            ['name' => 'Quà tặng theo mùa', 'slug' => 'qua-tang-theo-mua', 'status' => 'inactive'],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(
                ['slug' => $cat['slug']],
                ['name' => $cat['name'], 'status' => $cat['status']]
            );
        }
    }
}
