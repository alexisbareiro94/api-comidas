<?php

use App\Models\Food;
use App\Models\FoodRecipe;
use App\Models\FoodRecipeItem;
use App\Models\Meal;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

test('recipe parse endpoint extracts foods and macros successfully using AI', function () {
    config(['services.gemini.key' => 'fake-key']);

    $user = User::factory()->create();

    $expectedData = [
        'name' => 'pollo con ensalada',
        'items' => [
            [
                'name' => 'pechuga de pollo',
                'grams' => 200,
                'protein' => 46,
                'carbs' => 0,
                'fat' => 5,
                'kcal' => 230,
            ],
            [
                'name' => 'lechuga',
                'grams' => 100,
                'protein' => 1.5,
                'carbs' => 3,
                'fat' => 0.2,
                'kcal' => 15,
            ],
        ],
    ];

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => json_encode($expectedData)],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($user)
        ->postJson('/api/recipes/parse', [
            'description' => '200g pechuga de pollo y 100g lechuga',
        ]);

    $response->assertStatus(200)
        ->assertJson($expectedData);
});

test('user can create a recipe with custom manual foods and macros', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/recipes', [
            'name' => 'Tarta Especial',
            'items' => [
                [
                    'name' => 'Masa integral',
                    'grams' => 120.0,
                    'protein' => 12,
                    'carbs' => 60,
                    'fat' => 6,
                    'kcal' => 340,
                ],
            ],
        ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'recipe' => [
                'id',
                'name',
                'items' => [
                    ['id', 'recipe_id', 'food_id', 'grams', 'food'],
                ],
            ],
        ]);

    // Check custom food was created in DB and scaled to 100g base:
    // Protein per 100g: 12 * (100 / 120) = 10
    // Carbs per 100g: 60 * (100 / 120) = 50
    // Fat per 100g: 6 * (100 / 120) = 5
    // Kcal per 100g: 340 * (100 / 120) = 283.33 -> rounded to 283
    $this->assertDatabaseHas('foods', [
        'name' => 'Masa integral',
        'protein' => 10,
        'carbs' => 50,
        'fats' => 5,
        'calories' => 283,
    ]);

    $this->assertDatabaseHas('food_recipes', [
        'user_id' => $user->id,
        'name' => 'tarta especial',
    ]);
});

test('user can update a recipe with custom manual foods', function () {
    $user = User::factory()->create();
    $recipe = FoodRecipe::create(['user_id' => $user->id, 'name' => 'tarta']);

    $response = $this->actingAs($user)
        ->putJson("/api/recipes/{$recipe->id}", [
            'name' => 'tarta modificada',
            'items' => [
                [
                    'name' => 'Relleno de Verduras',
                    'grams' => 200.0,
                    'protein' => 6,
                    'carbs' => 20,
                    'fat' => 4,
                    'kcal' => 140,
                ],
            ],
        ]);

    $response->assertStatus(200);

    $this->assertDatabaseHas('foods', [
        'name' => 'Relleno de Verduras',
        'protein' => 3.0, // 6 * (100/200)
    ]);

    $this->assertDatabaseHas('food_recipes', [
        'id' => $recipe->id,
        'name' => 'tarta modificada',
    ]);
});

test('user can log a recipe directly to meals with simple whole recipe quantity scaling', function () {
    $user = User::factory()->create();

    $food = Food::create([
        'name' => 'Pollo Cocido',
        'calories' => 200,
        'protein' => 30.0,
        'carbs' => 0.0,
        'fats' => 8.0,
        'default_grams' => 100,
    ]);

    // Create a recipe: 200g of Pollo Cocido
    $recipe = FoodRecipe::create(['user_id' => $user->id, 'name' => 'pollo simple']);
    FoodRecipeItem::create(['recipe_id' => $recipe->id, 'food_id' => $food->id, 'grams' => 200]);

    // Log this recipe directly with recipe_quantity = 1.5 (eating 1.5 times the whole recipe)
    $response = $this->actingAs($user)
        ->postJson('/api/meals', [
            'description' => 'Almorcé mi receta de pollo',
            'recipe_id' => $recipe->id,
            'recipe_quantity' => 1.5,
            'hunger_level' => 'alta',
        ]);

    $response->assertStatus(201);

    // Scale factor = 1.5. Total grams of food = 200 * 1.5 = 300g.
    // Macros are:
    // P: 30 * 3 = 90
    // C: 0
    // G: 8 * 3 = 24
    // kcal: 200 * 3 = 600
    $this->assertDatabaseHas('meals', [
        'user_id' => $user->id,
        'description' => 'Almorcé mi receta de pollo',
        'hunger_level' => 'alta',
    ]);

    $meal = Meal::where('user_id', $user->id)->first();
    expect($meal->macros['P'])->toBe(90)
        ->and($meal->macros['C'])->toBe(0)
        ->and($meal->macros['G'])->toBe(24)
        ->and($meal->macros['kcal'])->toBe(600);

    // Assert the MealItem is logged and scaled correctly
    $this->assertDatabaseHas('meal_items', [
        'meal_id' => $meal->id,
        'food_id' => $food->id,
        'grams' => 300.0,
        'calculated_protein' => 90.0,
        'calculated_carbs' => 0.0,
        'calculated_fats' => 24.0,
        'calculated_kcal' => 600,
    ]);
});

test('user can log manual items directly to meals', function () {
    $user = User::factory()->create();

    $food = Food::create([
        'name' => 'Quesito',
        'calories' => 300,
        'protein' => 20.0,
        'carbs' => 2.0,
        'fats' => 25.0,
        'default_grams' => 100,
    ]);

    // Log a direct manual meal with 1 database food and 1 custom manual food
    $response = $this->actingAs($user)
        ->postJson('/api/meals', [
            'description' => 'Almuerzo Rápido',
            'items' => [
                [
                    'food_id' => $food->id,
                    'grams' => 50, // P: 10, C: 1, G: 12.5, kcal: 150
                ],
                [
                    'name' => 'Pan Arabe',
                    'grams' => 100,
                    'protein' => 8,
                    'carbs' => 55,
                    'fat' => 2,
                    'kcal' => 270,
                ],
            ],
        ]);

    $response->assertStatus(201);

    // Total macros sum:
    // P: 10 + 8 = 18
    // C: 1 + 55 = 56
    // G: 12.5 + 2 = 14.5 -> rounded to 15
    // kcal: 150 + 270 = 420
    $meal = Meal::where('user_id', $user->id)->first();
    expect($meal->macros['P'])->toBe(18)
        ->and($meal->macros['C'])->toBe(56)
        ->and($meal->macros['G'])->toBe(15)
        ->and($meal->macros['kcal'])->toBe(420);
});
