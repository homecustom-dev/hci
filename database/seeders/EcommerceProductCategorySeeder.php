<?php

namespace Database\Seeders;

use App\Models\EcommerceProductCategory;
use Illuminate\Database\Seeder;

class EcommerceProductCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'PIN',
                'code' => 'PIN',
                'description' => 'Produk pin custom',
            ],
            [
                'name' => 'KIPAS KERANG',
                'code' => 'KIPAS_KERANG',
                'description' => 'Produk kipas kerang custom',
            ],
            [
                'name' => 'GANTUNGAN KUNCI',
                'code' => 'GANTUNGAN_KUNCI',
                'description' => 'Produk gantungan kunci custom',
            ],
            [
                'name' => 'CELENGAN',
                'code' => 'CELENGAN',
                'description' => 'Produk celengan custom',
            ],
            [
                'name' => 'MDF',
                'code' => 'MDF',
                'description' => 'Produk MDF custom',
            ],
            [
                'name' => 'BINGKAI FOTO',
                'code' => 'BINGKAI_FOTO',
                'description' => 'Produk bingkai foto custom',
            ],
        ];

        foreach ($categories as $category) {
            EcommerceProductCategory::updateOrCreate(
                [
                    'code' => $category['code'],
                ],
                $category
            );
        }
    }
}