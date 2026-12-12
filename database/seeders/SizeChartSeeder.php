<?php

namespace Database\Seeders;

use App\Models\SizeChart;
use Illuminate\Database\Seeder;

class SizeChartSeeder extends Seeder
{
    /**
     * Bảng size MẪU (áp dụng chung cho quần áo, category_id = null).
     * Cột: size, cao từ-đến (cm), nặng từ-đến (kg), ngực, eo, mông (cm).
     * Hãy chỉnh theo form thực tế của shop trước khi demo.
     */
    public function run(): void
    {
        $charts = [
            'male' => [
                ['S',  160, 167, 50, 58,  88, 72,  90],
                ['M',  165, 172, 57, 65,  92, 76,  94],
                ['L',  170, 177, 64, 72,  96, 80,  98],
                ['XL', 175, 182, 71, 80, 100, 84, 102],
            ],
            'female' => [
                ['S',  148, 155, 40, 47, 80, 62,  86],
                ['M',  153, 160, 46, 53, 84, 66,  90],
                ['L',  158, 165, 52, 60, 88, 70,  94],
                ['XL', 163, 170, 59, 68, 92, 74,  98],
            ],
        ];

        foreach ($charts as $gender => $rows) {
            foreach ($rows as $i => [$size, $hMin, $hMax, $wMin, $wMax, $chest, $waist, $hip]) {
                SizeChart::create([
                    'category_id' => null,
                    'gender' => $gender,
                    'size' => $size,
                    'height_min' => $hMin,
                    'height_max' => $hMax,
                    'weight_min' => $wMin,
                    'weight_max' => $wMax,
                    'chest_cm' => $chest,
                    'waist_cm' => $waist,
                    'hip_cm' => $hip,
                    'sort_order' => $i + 1,
                ]);
            }
        }
    }
}
