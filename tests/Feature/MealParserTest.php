<?php

use App\Models\Food;
use App\Models\FoodAlias;
use App\Models\Meal;
use App\Models\MealItem;
use App\Models\User;
use App\Services\MealParserService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config(['services.gemini.key' => '']);
});

test('guest cannot log meals', function () {
    $response = $this->postJson('/api/meals', [
        'raw_description' => '3 huevos con queso y una rapidita',
    ]);

    $response->assertStatus(401);
});

test('user can log a meal successfully via api and retrieve parsed macros', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // Pre-create 'Huevo Entero' in foods table to test database direct resolution
    $huevo = Food::create([
        'name' => 'Huevo Entero',
        'calories' => 140,
        'protein' => 12.0,
        'carbs' => 1.2,
        'fats' => 10.0,
        'default_grams' => 100,
    ]);

    $response = $this->postJson('/api/meals', [
        'raw_description' => '3 huevos con queso y una rapidita',
        'hunger_level' => 'alta',
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'meal' => [
                'id',
                'user_id',
                'description',
                'macros',
                'hunger_level',
                'eaten_at',
                'items' => [
                    '*' => [
                        'id',
                        'meal_id',
                        'food_id',
                        'grams',
                        'calculated_protein',
                        'calculated_carbs',
                        'calculated_fats',
                        'calculated_kcal',
                        'food' => [
                            'id',
                            'name',
                        ],
                    ],
                ],
            ],
        ]);

    // Check Meal database entry
    $meal = Meal::first();
    expect($meal)->not->toBeNull()
        ->and($meal->user_id)->toBe($user->id)
        ->and($meal->hunger_level)->toBe('alta')
        ->and($meal->macros['P'])->toBe(33)
        ->and($meal->macros['C'])->toBe(26)
        ->and($meal->macros['G'])->toBe(24)
        ->and($meal->macros['kcal'])->toBe(450);

    // Check MealItem database entries and mapping
    $mealItems = MealItem::all();
    expect($mealItems)->toHaveCount(3);

    // Verifying egg resolved directly to the pre-created Huevo Entero record
    $eggItem = $mealItems->firstWhere('calculated_protein', 18.0);
    expect($eggItem)->not->toBeNull()
        ->and($eggItem->food_id)->toBe($huevo->id);

    // Verifying dynamic food creation for 'Queso' (scaled to 100g)
    $quesoFood = Food::where('name', 'Queso')->first();
    expect($quesoFood)->not->toBeNull()
        // Mock item: 20g, protein 5 -> 100g base = 25
        ->and($quesoFood->protein)->toBe(25.0)
        // Mock item: 20g, fat 6 -> 100g base = 30
        ->and($quesoFood->fats)->toBe(30.0);
});

test('resolve food dynamically scales custom macros to 100g', function () {
    $service = app(MealParserService::class);
    $user = User::factory()->create();

    // Call resolveFood internally via public/protected parsing trigger
    $meal = $service->parseAndSaveMeal($user, 'hamburguesa doble de 200g con queso', 'media');

    expect($meal->items)->toHaveCount(1);

    $item = $meal->items->first();
    expect($item->food->name)->toBe('Alimento Genérico')
        // Mock default for unmatched strings has 100g, protein 20, carbs 30, fats 10, kcal 290
        ->and($item->food->protein)->toBe(20.0)
        ->and($item->food->carbs)->toBe(30.0);
});

test('resolve food matches existing alias successfully', function () {
    $service = app(MealParserService::class);
    $user = User::factory()->create();

    $food = Food::create([
        'name' => 'Queso Parmesano',
        'calories' => 400,
        'protein' => 38.0,
        'carbs' => 3.0,
        'fats' => 26.0,
        'default_grams' => 100,
    ]);

    FoodAlias::create([
        'food_id' => $food->id,
        'alias' => 'queso', // matches the mock item name 'Queso' exactly
    ]);

    // This will trigger 'Queso' in mock and should resolve to 'Queso Parmesano' via alias
    $meal = $service->parseAndSaveMeal($user, '3 huevos con queso y una rapidita');

    $quesoItem = $meal->items->firstWhere('calculated_protein', 5.0);
    expect($quesoItem)->not->toBeNull()
        ->and($quesoItem->food_id)->toBe($food->id);
});
