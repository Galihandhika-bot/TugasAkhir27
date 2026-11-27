<?php

namespace Database\Seeders;

use App\Models\FnbCategory;
use App\Models\FnbItem;
use Illuminate\Database\Seeder;

class FnbMenuSeeder extends Seeder
{
    public function run(): void
    {
        $makanan = FnbCategory::updateOrCreate(['name' => 'Makanan'], ['is_active' => true]);
        $minuman = FnbCategory::updateOrCreate(['name' => 'Minuman'], ['is_active' => true]);
        $snack = FnbCategory::updateOrCreate(['name' => 'Snack'], ['is_active' => true]);

        $menus = [
            ['category' => 'Makanan', 'name' => 'Indomie goreng telur', 'price' => 10000],
            ['category' => 'Makanan', 'name' => 'Indomie kuah', 'price' => 7000],
            ['category' => 'Makanan', 'name' => 'Indomie kuah telur', 'price' => 10000],
            ['category' => 'Makanan', 'name' => 'Indomie double', 'price' => 12000],
            ['category' => 'Makanan', 'name' => 'Indomie double telur', 'price' => 15000],
            ['category' => 'Makanan', 'name' => 'Pop Mie', 'price' => 8000],

            ['category' => 'Minuman', 'name' => 'Es teh manis', 'price' => 4000],
            ['category' => 'Minuman', 'name' => 'Teh hangat', 'price' => 3000],
            ['category' => 'Minuman', 'name' => 'Es jeruk', 'price' => 5000],
            ['category' => 'Minuman', 'name' => 'Jeruk hangat', 'price' => 4000],
            ['category' => 'Minuman', 'name' => 'Nutrisari', 'price' => 5000],
            ['category' => 'Minuman', 'name' => 'Pop Ice', 'price' => 5000],
            ['category' => 'Minuman', 'name' => 'Milo', 'price' => 6000],
            ['category' => 'Minuman', 'name' => 'Chocolatos chocolate', 'price' => 5000],
            ['category' => 'Minuman', 'name' => 'Chocolatos matcha', 'price' => 5000],
            ['category' => 'Minuman', 'name' => 'Good Day Cappuccino', 'price' => 5000],
            ['category' => 'Minuman', 'name' => 'Good Day Freeze', 'price' => 5000],
            ['category' => 'Minuman', 'name' => 'Kopi hitam', 'price' => 4000],
            ['category' => 'Minuman', 'name' => 'Kopi susu', 'price' => 5000],
            ['category' => 'Minuman', 'name' => 'Energen', 'price' => 5000],
            ['category' => 'Minuman', 'name' => 'Maxtea Tarik', 'price' => 5000],
            ['category' => 'Minuman', 'name' => 'Soda gembira', 'price' => 10000],

            ['category' => 'Minuman', 'subcategory' => 'Minuman Dingin', 'name' => 'Aqua 600 ml', 'price' => 4000],
            ['category' => 'Minuman', 'subcategory' => 'Minuman Dingin', 'name' => 'Teh Pucuk', 'price' => 4000],
            ['category' => 'Minuman', 'subcategory' => 'Minuman Dingin', 'name' => 'Teh Kotak', 'price' => 4000],
            ['category' => 'Minuman', 'subcategory' => 'Minuman Dingin', 'name' => 'Coca-Cola', 'price' => 5000],
            ['category' => 'Minuman', 'subcategory' => 'Minuman Dingin', 'name' => 'Sprite', 'price' => 5000],
            ['category' => 'Minuman', 'subcategory' => 'Minuman Dingin', 'name' => 'Good Day botol', 'price' => 6000],

            ['category' => 'Snack', 'name' => 'Kentang goreng', 'price' => 12000],
            ['category' => 'Snack', 'name' => 'Nugget (10 pcs)', 'price' => 17000],
            ['category' => 'Snack', 'name' => 'Sosis goreng (2 pcs)', 'price' => 8000],
            ['category' => 'Snack', 'name' => 'Tahu crispy', 'price' => 10000],
        ];

        $categoryMap = [
            'Makanan' => $makanan,
            'Minuman' => $minuman,
            'Snack' => $snack,
        ];

        foreach ($menus as $menu) {
            $category = $categoryMap[$menu['category']];
            FnbItem::updateOrCreate(
                ['name' => $menu['name']],
                [
                    'fnb_category_id' => $category->id,
                    'subcategory' => $menu['subcategory'] ?? null,
                    'price' => $menu['price'],
                    'quantity' => 100,
                    'is_available' => true,
                ],
            );
        }
    }
}
