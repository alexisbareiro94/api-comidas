<?php

use App\Models\Food;
use App\Models\FoodRecipe;
use App\Models\FoodRecipeItem;
use App\Models\Meal;
use App\Models\User;
use App\Services\MealParserService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

test('meal parser expands composite recipe correctly', function () {
    config(['services.gemini.key' => 'fake-gemini-key']);

    $user = User::factory()->create();

    // Create base foods with exact macros per 100g
    $avena = Food::create([
        'name' => 'Avena',
        'calories' => 380,
        'protein' => 13.0,
        'carbs' => 68.0,
        'fats' => 7.0,
        'default_grams' => 100,
    ]);

    $huevo = Food::create([
        'name' => 'Huevo',
        'calories' => 140,
        'protein' => 12.0,
        'carbs' => 1.0,
        'fats' => 10.0,
        'default_grams' => 50,
    ]);

    $leche = Food::create([
        'name' => 'Leche',
        'calories' => 60,
        'protein' => 3.0,
        'carbs' => 5.0,
        'fats' => 3.0,
        'default_grams' => 100,
    ]);

    // Create a recipe for the user
    // 1 pan de avena = 60g avena, 50g huevo (1 unit), 40g leche
    $recipe = FoodRecipe::create([
        'user_id' => $user->id,
        'name' => 'pan de avena',
    ]);

    FoodRecipeItem::create(['recipe_id' => $recipe->id, 'food_id' => $avena->id, 'grams' => 60.0]);
    FoodRecipeItem::create(['recipe_id' => $recipe->id, 'food_id' => $huevo->id, 'grams' => 50.0]);
    FoodRecipeItem::create(['recipe_id' => $recipe->id, 'food_id' => $leche->id, 'grams' => 40.0]);

    // Expected Gemini API Structured Response JSON
    $geminiJsonText = json_encode([
        'description' => 'Desayuné 1 pan de avena',
        'total_macros' => [
            'protein' => 15,
            'carbs' => 45,
            'fat' => 10,
            'kcal' => 330,
        ],
        'items' => [
            [
                'name' => 'pan de avena',
                'quantity' => 1,
                'grams' => 150,
                'protein' => 15,
                'carbs' => 45,
                'fat' => 10,
                'kcal' => 330,
            ],
        ],
    ]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $geminiJsonText],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $service = app(MealParserService::class);
    $meal = $service->parseAndSaveMeal($user, 'Desayuné 1 pan de avena');

    // 1. Check parent meal exists and description is parsed
    expect($meal)->not->toBeNull()
        ->and($meal->user_id)->toBe($user->id)
        ->and($meal->description)->toBe('Desayuné 1 pan de avena');

    // 2. Check that the recipe was expanded into the 3 child foods
    $items = $meal->items()->get();
    expect($items)->toHaveCount(3);

    // Verify individual items and exact scaled macros:
    // Avena: 60g. P: 13 * 0.6 = 7.8, C: 68 * 0.6 = 40.8, G: 7 * 0.6 = 4.2, Kcal: 380 * 0.6 = 228
    $avenaItem = $items->firstWhere('food_id', $avena->id);
    expect($avenaItem)->not->toBeNull()
        ->and($avenaItem->grams)->toBe(60.0)
        ->and($avenaItem->calculated_protein)->toBe(7.8)
        ->and($avenaItem->calculated_carbs)->toBe(40.8)
        ->and($avenaItem->calculated_fats)->toBe(4.2)
        ->and($avenaItem->calculated_kcal)->toBe(228);

    // Huevo: 50g. P: 12 * 0.5 = 6.0, C: 1 * 0.5 = 0.5, G: 10 * 0.5 = 5.0, Kcal: 140 * 0.5 = 70
    $huevoItem = $items->firstWhere('food_id', $huevo->id);
    expect($huevoItem)->not->toBeNull()
        ->and($huevoItem->grams)->toBe(50.0)
        ->and($huevoItem->calculated_protein)->toBe(6.0)
        ->and($huevoItem->calculated_carbs)->toBe(0.5)
        ->and($huevoItem->calculated_fats)->toBe(5.0)
        ->and($huevoItem->calculated_kcal)->toBe(70);

    // Leche: 40g. P: 3 * 0.4 = 1.2, C: 5 * 0.4 = 2.0, G: 3 * 0.4 = 1.2, Kcal: 60 * 0.4 = 24
    $lecheItem = $items->firstWhere('food_id', $leche->id);
    expect($lecheItem)->not->toBeNull()
        ->and($lecheItem->grams)->toBe(40.0)
        ->and($lecheItem->calculated_protein)->toBe(1.2)
        ->and($lecheItem->calculated_carbs)->toBe(2.0)
        ->and($lecheItem->calculated_fats)->toBe(1.2)
        ->and($lecheItem->calculated_kcal)->toBe(24);

    // 3. Parent Meal macros must be the sum of expanded items!
    // Sum P: 7.8 + 6.0 + 1.2 = 15.0
    // Sum C: 40.8 + 0.5 + 2.0 = 43.3 -> rounded to 43
    // Sum G: 4.2 + 5.0 + 1.2 = 10.4 -> rounded to 10
    // Sum Kcal: 228 + 70 + 24 = 322
    expect($meal->macros['P'])->toBe(15)
        ->and($meal->macros['C'])->toBe(43)
        ->and($meal->macros['G'])->toBe(10)
        ->and($meal->macros['kcal'])->toBe(322);
});
