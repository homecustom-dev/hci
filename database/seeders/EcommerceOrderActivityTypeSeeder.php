<?php

namespace Database\Seeders;

use App\Models\EcommerceOrderActivityType;
use Illuminate\Database\Seeder;

class EcommerceOrderActivityTypeSeeder extends Seeder
{
    public function run(): void
    {
        $activities = [
            [
                'code' => 10,
                'activity' => 'order_created',
                'name' => 'Order dibuat',
                'description' => 'Order berhasil dibuat.',
            ],
            [
                'code' => 20,
                'activity' => 'order_imported',
                'name' => 'Order diimport',
                'description' => 'Order berhasil diimport ke sistem produksi.',
            ],
            [
                'code' => 30,
                'activity' => 'design_started',
                'name' => 'Desain dimulai',
                'description' => 'Proses desain order dimulai.',
            ],
            [
                'code' => 40,
                'activity' => 'design_completed',
                'name' => 'Desain selesai',
                'description' => 'Proses desain order selesai.',
            ],
            [
                'code' => 50,
                'activity' => 'production_started',
                'name' => 'Produksi dimulai',
                'description' => 'Proses produksi order dimulai.',
            ],
            [
                'code' => 60,
                'activity' => 'production_completed',
                'name' => 'Produksi selesai',
                'description' => 'Proses produksi order selesai.',
            ],
            [
                'code' => 70,
                'activity' => 'order_cancelled',
                'name' => 'Order dibatalkan',
                'description' => 'Order dibatalkan.',
            ],
        ];

        foreach ($activities as $activity) {
            EcommerceOrderActivityType::updateOrCreate(
                [
                    'code' => $activity['code'],
                ],
                $activity
            );
        }
    }
}