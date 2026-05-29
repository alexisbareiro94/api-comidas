<?php

use App\Models\Food;
use App\Models\Meal;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('guests are unauthorized to view foods or meals', function () {
    $this->getJson('/api/foods')->assertStatus(401);
    $this->getJson('/api/meals')->assertStatus(401);
});

test('authenticated user can retrieve all foods', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Food::create([
        'name' => 'Test Apple',
        'calories' => 52,
        'protein' => 0.3,
        'carbs' => 14,
        'fats' => 0.2,
        'default_grams' => 100,
    ]);

    $response = $this->getJson('/api/foods');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'foods' => [
                '*' => [
                    'id',
                    'name',
                    'calories',
                    'protein',
                    'carbs',
                    'fats',
                    'default_grams',
                    'aliases',
                ],
            ],
        ]);
});

test('authenticated user can retrieve all meals', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Meal::create([
        'user_id' => $user->id,
        'description' => 'Test Meal Description',
        'macros' => [
            'P' => 20,
            'C' => 30,
            'G' => 10,
            'kcal' => 290,
        ],
        'hunger_level' => 'media',
        'eaten_at' => now(),
    ]);

    $response = $this->getJson('/api/meals');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'meals' => [
                '*' => [
                    'id',
                    'user_id',
                    'description',
                    'macros',
                    'hunger_level',
                    'eaten_at',
                    'items',
                ],
            ],
        ]);
});

test('guests are unauthorized to view meal macros', function () {
    $this->getJson('/api/meals/macros')->assertStatus(401);
});

test('authenticated user can retrieve macros for a single date', function () {
    $user = User::factory()->create([
        'daily_calorie_target' => 2000,
        'protein_target' => 150,
        'carbs_target' => 250,
        'fats_target' => 70,
    ]);
    $this->actingAs($user);

    $date = '2026-05-28';

    Meal::create([
        'user_id' => $user->id,
        'description' => 'Tostadas con Huevo',
        'macros' => [
            'P' => 25,
            'C' => 30,
            'G' => 15,
            'kcal' => 355,
        ],
        'hunger_level' => 'media',
        'eaten_at' => "$date 08:30:00",
    ]);

    Meal::create([
        'user_id' => $user->id,
        'description' => 'Pollo con Arroz',
        'macros' => [
            'P' => 45,
            'C' => 60,
            'G' => 10,
            'kcal' => 510,
        ],
        'hunger_level' => 'baja',
        'eaten_at' => "$date 13:15:00",
    ]);

    $response = $this->getJson("/api/meals/macros?date={$date}");

    $response->assertStatus(200)
        ->assertJson([
            'date' => $date,
            'totals' => [
                'calories' => 865,
                'protein' => 70,
                'carbs' => 90,
                'fat' => 25,
            ],
            'targets' => [
                'calories' => 2000,
                'protein' => 150,
                'carbs' => 250,
                'fat' => 70,
            ],
        ])
        ->assertJsonCount(2, 'meals')
        ->assertJsonStructure([
            'date',
            'totals' => ['calories', 'protein', 'carbs', 'fat'],
            'targets' => ['calories', 'protein', 'carbs', 'fat'],
            'meals' => [
                '*' => [
                    'id',
                    'description',
                    'hunger_level',
                    'eaten_at',
                    'macros' => ['kcal', 'P', 'C', 'G'],
                ],
            ],
        ]);
});

test('authenticated user can retrieve macros for a range of dates', function () {
    $user = User::factory()->create([
        'daily_calorie_target' => 2000,
        'protein_target' => 150,
        'carbs_target' => 250,
        'fats_target' => 70,
    ]);
    $this->actingAs($user);

    Meal::create([
        'user_id' => $user->id,
        'description' => 'Comida Dia 1',
        'macros' => [
            'P' => 20,
            'C' => 30,
            'G' => 10,
            'kcal' => 290,
        ],
        'hunger_level' => 'media',
        'eaten_at' => '2026-05-20 09:00:00',
    ]);

    Meal::create([
        'user_id' => $user->id,
        'description' => 'Comida Dia 2',
        'macros' => [
            'P' => 30,
            'C' => 40,
            'G' => 15,
            'kcal' => 415,
        ],
        'hunger_level' => 'alta',
        'eaten_at' => '2026-05-22 14:00:00',
    ]);

    $response = $this->getJson('/api/meals/macros?start_date=2026-05-20&end_date=2026-05-22');

    $response->assertStatus(200)
        ->assertJson([
            'start_date' => '2026-05-20',
            'end_date' => '2026-05-22',
        ])
        ->assertJsonCount(3, 'days'); // 20th, 21st, 22nd

    // Day 1 (2026-05-20) has meal
    $response->assertJsonPath('days.0.date', '2026-05-20');
    $response->assertJsonPath('days.0.totals.calories', 290);
    $response->assertJsonCount(1, 'days.0.meals');

    // Day 2 (2026-05-21) has no meal
    $response->assertJsonPath('days.1.date', '2026-05-21');
    $response->assertJsonPath('days.1.totals.calories', 0);
    $response->assertJsonCount(0, 'days.1.meals');

    // Day 3 (2026-05-22) has meal
    $response->assertJsonPath('days.2.date', '2026-05-22');
    $response->assertJsonPath('days.2.totals.calories', 415);
    $response->assertJsonCount(1, 'days.2.meals');
});

test('macros endpoint validates incorrect dates', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->getJson('/api/meals/macros?date=invalid-date')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['date']);

    $this->getJson('/api/meals/macros?start_date=2026-05-22&end_date=2026-05-20')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['end_date']);
});
