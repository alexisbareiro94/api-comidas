<?php

use App\Models\AiInteraction;
use App\Models\Food;
use App\Models\FoodAlias;
use App\Models\FoodRecipe;
use App\Models\FoodRecipeItem;
use App\Models\Meal;
use App\Models\MealItem;
use App\Models\Reminder;
use App\Models\User;
use App\Models\UserAllergy;
use App\Models\UserDislikedFood;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;

uses(LazilyRefreshDatabase::class);

test('it can handle all new phase 2 models and their relationships', function () {
    // 1. Test User with new profile fields
    $user = User::factory()->create([
        'weight_kg' => 78.5,
        'height_cm' => 176.0,
        'age' => 25,
        'target' => 'muscle_gain',
        'daily_calorie_target' => 2800,
        'protein_target' => 160,
        'carbs_target' => 300,
        'training_days' => ['lunes', 'miércoles', 'viernes'],
        'preferred_training_time' => '19:00',
    ]);

    expect($user->weight_kg)->toBe(78.5)
        ->and($user->height_cm)->toBe(176.0)
        ->and($user->age)->toBe(25)
        ->and($user->target)->toBe('muscle_gain')
        ->and($user->daily_calorie_target)->toBe(2800)
        ->and($user->protein_target)->toBe(160)
        ->and($user->carbs_target)->toBe(300)
        ->and($user->training_days)->toBe(['lunes', 'miércoles', 'viernes'])
        ->and($user->preferred_training_time)->toBe('19:00');

    // 2. Test UserAllergies
    $allergy = UserAllergy::create([
        'user_id' => $user->id,
        'name' => 'maní',
    ]);

    expect($user->allergies)->toHaveCount(1)
        ->and($user->allergies->first()->name)->toBe('maní')
        ->and($allergy->user->id)->toBe($user->id);

    // 3. Test Foods
    $food = Food::create([
        'name' => 'Huevo Entero',
        'calories' => 70,
        'protein' => 6.0,
        'carbs' => 0.6,
        'fats' => 5.0,
        'default_grams' => 50,
    ]);

    expect($food->name)->toBe('Huevo Entero')
        ->and($food->calories)->toBe(70)
        ->and($food->protein)->toBe(6.0)
        ->and($food->carbs)->toBe(0.6)
        ->and($food->fats)->toBe(5.0)
        ->and($food->default_grams)->toBe(50);

    // 4. Test UserDislikedFood
    $dislike = UserDislikedFood::create([
        'user_id' => $user->id,
        'food_id' => $food->id,
    ]);

    expect($user->dislikedFoods)->toHaveCount(1)
        ->and($user->dislikedFoods->first()->food->id)->toBe($food->id)
        ->and($dislike->user->id)->toBe($user->id);

    // 5. Test FoodAlias
    $alias = FoodAlias::create([
        'food_id' => $food->id,
        'alias' => 'huevo de gallina',
    ]);

    expect($food->aliases)->toHaveCount(1)
        ->and($food->aliases->first()->alias)->toBe('huevo de gallina')
        ->and($alias->food->id)->toBe($food->id);

    // 6. Test FoodRecipe & FoodRecipeItems
    $recipe = FoodRecipe::create([
        'user_id' => $user->id,
        'name' => 'Omelette simple',
    ]);
    $recipeItem = FoodRecipeItem::create([
        'recipe_id' => $recipe->id,
        'food_id' => $food->id,
        'grams' => 100.0,
    ]);

    expect($recipe->items)->toHaveCount(1)
        ->and($recipe->items->first()->grams)->toBe(100.0)
        ->and($recipeItem->recipe->name)->toBe('Omelette simple')
        ->and($recipeItem->food->name)->toBe('Huevo Entero');

    // 7. Test Meals and MealItems
    $meal = Meal::create([
        'user_id' => $user->id,
        'description' => 'Desayuno rico en proteína',
        'macros' => ['P' => 18, 'C' => 2, 'G' => 15, 'kcal' => 210],
        'hunger_level' => 'alta',
        'eaten_at' => Carbon::now(),
    ]);

    $mealItem = MealItem::create([
        'meal_id' => $meal->id,
        'food_id' => $food->id,
        'grams' => 150.0,
        'calculated_protein' => 18.0,
        'calculated_carbs' => 1.8,
        'calculated_fats' => 15.0,
        'calculated_kcal' => 210,
    ]);

    expect($meal->items)->toHaveCount(1)
        ->and($meal->items->first()->grams)->toBe(150.0)
        ->and($mealItem->meal->description)->toBe('Desayuno rico en proteína')
        ->and($mealItem->food->name)->toBe('Huevo Entero');

    // 8. Test Reminders
    $reminder = Reminder::create([
        'user_id' => $user->id,
        'type' => 'protein_missed',
        'message' => 'Llevas poca proteína hoy',
        'trigger_reason' => 'Proteína consumida menor al 50% de la meta',
        'triggered_at' => Carbon::now(),
    ]);

    expect($user->reminders)->toHaveCount(1)
        ->and($user->reminders->first()->type)->toBe('protein_missed')
        ->and($reminder->user->id)->toBe($user->id);

    // 9. Test AiInteractions
    $interaction = AiInteraction::create([
        'user_id' => $user->id,
        'context_json' => ['protein_remaining' => 100],
        'prompt' => '¿Qué ceno hoy?',
        'response' => 'Te sugiero pechuga de pollo',
        'tokens_used' => 120,
    ]);

    expect($user->aiInteractions)->toHaveCount(1)
        ->and($user->aiInteractions->first()->prompt)->toBe('¿Qué ceno hoy?')
        ->and($interaction->user->id)->toBe($user->id)
        ->and($interaction->context_json)->toBe(['protein_remaining' => 100]);
});
