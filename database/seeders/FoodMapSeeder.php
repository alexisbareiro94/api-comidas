<?php

namespace Database\Seeders;

use App\Models\FoodMap;
use Illuminate\Database\Seeder;

class FoodMapSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $foods = [
            [
                'name' => 'Huevo entero',
                'protein' => 6,
                'carbs' => 0,
                'fat' => 5,
                'calories' => 70,
            ],
            [
                'name' => 'Pan integral (1 rodaja)',
                'protein' => 3,
                'carbs' => 12,
                'fat' => 1,
                'calories' => 70,
            ],
            [
                'name' => 'Queso Port Salut (30g)',
                'protein' => 7,
                'carbs' => 0,
                'fat' => 6,
                'calories' => 80,
            ],
            [
                'name' => 'Pechuga de pollo (100g)',
                'protein' => 31,
                'carbs' => 0,
                'fat' => 4,
                'calories' => 165,
            ],
            [
                'name' => 'Whey Protein (1 scoop)',
                'protein' => 25,
                'carbs' => 2,
                'fat' => 1.5,
                'calories' => 120,
            ],
            [
                'name' => 'Arroz blanco cocido (100g)',
                'protein' => 3,
                'carbs' => 28,
                'fat' => 0.5,
                'calories' => 130,
            ],
            [
                'name' => 'Palta (100g)',
                'protein' => 2,
                'carbs' => 9,
                'fat' => 15,
                'calories' => 160,
            ],
            [
                'name' => 'Avena en hojuelas (50g)',
                'protein' => 7,
                'carbs' => 33,
                'fat' => 4,
                'calories' => 200,
            ],
            [
                'name' => 'Banana (1 mediana)',
                'protein' => 1,
                'carbs' => 27,
                'fat' => 0.3,
                'calories' => 105,
            ],
        ];

        foreach ($foods as $food) {
            FoodMap::updateOrCreate(['name' => $food['name']], $food);
        }
    }
}
