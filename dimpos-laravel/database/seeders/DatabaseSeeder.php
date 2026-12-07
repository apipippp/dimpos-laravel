<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Pemilik',
                'email' => 'admin@dimpos.local',
                'role' => 'admin',
                'password' => Hash::make('admin123'),
            ]
        );

        User::updateOrCreate(
            ['username' => 'kasir'],
            [
                'name' => 'Kasir',
                'email' => 'kasir@dimpos.local',
                'role' => 'kasir',
                'password' => Hash::make('kasir123'),
            ]
        );

        $defaults = [
            'store_name' => 'Cemil.Land',
            'store_tagline' => 'Naikin mood seharian',
            'store_address' => 'Purbalingga, Jawa Tengah',
            'store_phone' => '085726936936',
            'store_instagram' => '@cemil.land',
            'ongkir_free_km' => '2',
            'ongkir_rate' => '2000',
            'bank_info' => "BRI 0000-00-000000-00-0\na.n. Cemil Land",
            'qris_image' => '',
            'receipt_footer' => 'Terima kasih sudah jajan di Cemil.Land!',
            'receipt_width' => '58',
            'printer_driver' => 'browser',
            'printer_target' => 'POS-58',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['skey' => $key], ['svalue' => $value]);
        }

        $categoriesData = [
            ['name' => 'Dimsum', 'sort_order' => 1],
            ['name' => 'Dimsum Cake', 'sort_order' => 2],
            ['name' => 'Gorengan', 'sort_order' => 3],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['name']] = Category::firstOrCreate(
                ['slug' => Str::slug($cat['name'])],
                ['name' => $cat['name'], 'sort_order' => $cat['sort_order']]
            );
        }

        $menus = [
            ['Dimsum Mentai', 'Dimsum', 23000, 'Isi 6, saus mentai torch', 'dimsum-mentai.jpg'],
            ['Mentai Tartar', 'Dimsum', 22000, 'Isi 6, saus mentai & tartar', 'mentai-tartar.jpg'],
            ['Gyoza', 'Dimsum', 22000, 'Isi 6, saus mentai & tartar', 'gyoza.jpg'],
            ['Dimsum Cake', 'Dimsum Cake', 38000, 'Isi 10, saus mentai torch', 'dimsum-cake.jpg'],
            ['Dimsum Goreng Keju', 'Gorengan', 12000, 'Isi 3, saus sambal bangkok', 'dimsum-goreng-keju.jpg'],
        ];

        $assetDir = database_path('seeders/assets/menus');

        foreach ($menus as [$name, $categoryName, $price, $description, $imageFile]) {
            $imagePath = null;
            $sourceFile = $assetDir . DIRECTORY_SEPARATOR . $imageFile;
            if (is_file($sourceFile)) {
                $imagePath = 'menus/' . $imageFile;
                Storage::disk('public')->put($imagePath, file_get_contents($sourceFile));
            }

            Menu::updateOrCreate(
                ['name' => $name],
                [
                    'category_id' => $categories[$categoryName]->id,
                    'price' => $price,
                    'description' => $description ?: null,
                    'image' => $imagePath,
                    'is_available' => true,
                ]
            );
        }
    }
}
