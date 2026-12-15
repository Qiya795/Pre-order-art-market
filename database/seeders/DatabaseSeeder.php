<?php

namespace Database\Seeders;

use App\Models\PreorderPeriod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::firstOrCreate([
            'email' => 'admin@artmarket.test',
        ], [
            'name' => 'Admin Art Market',
            'password' => bcrypt('password123'),
        ]);

        $period = PreorderPeriod::firstOrCreate([
            'slug' => 'october-art-market',
        ], [
            'name' => 'October Art Market',
            'description' => 'Pre-order merchandise edisi Oktober dengan berbagai koleksi unik.',
            'banner_image' => null,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(10),
            'is_published' => true,
        ]);

        Product::query()
            ->where('preorder_period_id', $period->id)
            ->whereIn('name', ['Tote Bag', 'Pin Button Set'])
            ->update(['is_active' => false]);

        $products = [
            [
                'slug' => 'pmh-pin-button',
                'name' => 'PMH Pin Button',
                'category' => 'Pin Button',
                'description' => 'Pin button bertema Project Hail Mary.',
                'base_price' => 15000,
                'variant' => 'Desain sesuai ilustrasi admin',
            ],
            [
                'slug' => 'pmh-keychain-ryland-grace',
                'name' => 'PMH Keychain — Ryland Grace',
                'category' => 'Keychain',
                'description' => 'Gantungan kunci bertema Ryland Grace dari Project Hail Mary.',
                'base_price' => 35000,
                'variant' => 'Desain Ryland Grace',
            ],
            [
                'slug' => 'pmh-keychain-rocky',
                'name' => 'PMH Keychain — Rocky',
                'category' => 'Keychain',
                'description' => 'Gantungan kunci bertema Rocky dari Project Hail Mary.',
                'base_price' => 35000,
                'variant' => 'Desain Rocky',
            ],
            [
                'slug' => 'pmh-sticker-pack',
                'name' => 'PMH Sticker Pack',
                'category' => 'Sticker Pack',
                'description' => 'Satu paket stiker bertema Project Hail Mary.',
                'base_price' => 20000,
                'variant' => 'Isi paket sesuai desain admin',
            ],
            [
                'slug' => 'ryland-grace-plushie',
                'name' => 'Ryland Grace Plushie',
                'category' => 'Plushie',
                'description' => 'Boneka plushie bertema Ryland Grace dari Project Hail Mary.',
                'base_price' => 120000,
                'variant' => 'Spesifikasi sesuai pengaturan admin',
            ],
            [
                'slug' => 'grace-blanket-handkerchief',
                'name' => 'Grace Blanket (Handkerchief)',
                'category' => 'Handkerchief',
                'description' => 'Kain saputangan bertema Grace dari Project Hail Mary.',
                'base_price' => 30000,
                'variant' => 'Ukuran atau desain sesuai pengaturan admin',
            ],
        ];

        foreach ($products as $productData) {
            $variantName = $productData['variant'];
            unset($productData['variant']);

            $product = Product::firstOrCreate(
                ['slug' => $productData['slug']],
                $productData + [
                    'preorder_period_id' => $period->id,
                    'image' => null,
                    'is_active' => true,
                ],
            );

            ProductVariant::firstOrCreate(
                [
                    'product_id' => $product->id,
                    'name' => $variantName,
                ],
                [
                    'additional_price' => 0,
                    'is_active' => true,
                ],
            );
        }
    }
}
