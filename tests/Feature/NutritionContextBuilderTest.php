<?php

use App\Models\DailyLog;
use App\Models\Food;
use App\Models\Meal;
use App\Models\User;
use App\Models\UserAllergy;
use App\Models\UserDislikedFood;
use App\Models\Workout;
use App\Services\NutritionContextBuilder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;

uses(LazilyRefreshDatabase::class);

test('it correctly builds the complete assistant context', function () {
    Carbon::setTestNow('2026-05-22 15:00:00'); // Friday

    $user = User::factory()->create([
        'daily_calorie_target' => 2000,
        'protein_target' => 150,
        'carbs_target' => 200,
        'sleep_time' => '22:00',
        'wake_time' => '06:00',
    ]);

    // 1. Setup restrictions
    UserAllergy::create([
        'user_id' => $user->id,
        'name' => 'Maní',
    ]);

    $dislikedFood = Food::create([
        'name' => 'Cebolla',
        'calories' => 40,
        'protein' => 1.1,
        'carbs' => 9.3,
        'fats' => 0.1,
        'default_grams' => 100,
    ]);

    UserDislikedFood::create([
        'user_id' => $user->id,
        'food_id' => $dislikedFood->id,
    ]);

    // 2. Setup today's workout and meal
    $workout = Workout::create([
        'user_id' => $user->id,
        'date' => '2026-05-22',
        'start_time' => '08:00:00',
        'period' => 'mañana',
        'muscular_groups' => ['espalda'],
        'intensity' => 'media',
        'duration_minutes' => 45, // quema 45 * 9 = 405
    ]);

    $meal = Meal::create([
        'user_id' => $user->id,
        'description' => 'Desayuno completo',
        'macros' => ['P' => 25, 'C' => 30, 'G' => 8, 'kcal' => 292],
        'hunger_level' => 'media',
        'eaten_at' => '2026-05-22 09:00:00', // 6 hours (360 mins) before test time (15:00)
    ]);

    // Update today's water/supplements
    $log = DailyLog::where('user_id', $user->id)->whereDate('date', '2026-05-22')->first();
    $log->update([
        'water_ml' => 1500,
        'supplements' => ['creatina'],
    ]);

    $builder = app(NutritionContextBuilder::class);
    $context = $builder->buildContext($user, 'alta');

    expect($context)->toBeArray()
        ->toHaveKeys(['history', 'today', 'current_status', 'restrictions']);

    // 3. Assert today's consumed & targets
    expect($context['today']['targets']['calories'])->toBe(2000)
        ->and($context['today']['consumed']['calories'])->toBe(292)
        ->and($context['today']['consumed']['protein'])->toBe(25)
        ->and($context['today']['burned_calories'])->toBe(405)
        ->and($context['today']['water_ml'])->toBe(1500)
        ->and($context['today']['supplements'])->toContain('creatina');

    // 4. Assert current active status & timing
    expect($context['current_status']['time_of_day'])->toBe('15:00')
        ->and($context['current_status']['hunger_level'])->toBe('alta')
        ->and($context['current_status']['minutes_since_last_meal'])->toBe(360)
        ->and($context['current_status']['workout_today']['duration_minutes'])->toBe(45)
        ->and($context['current_status']['workout_today']['intensity'])->toBe('media')
        ->and($context['current_status']['sleep_status']['sleep_time'])->toBe('22:00')
        ->and($context['current_status']['sleep_status']['wake_time'])->toBe('06:00')
        ->and($context['current_status']['sleep_status']['target_hours'])->toBe(8.0);

    // 5. Assert restrictions
    expect($context['restrictions']['allergies'])->toContain('Maní')
        ->and($context['restrictions']['disliked_foods'])->toContain('Cebolla');

    Carbon::setTestNow(); // Reset
});
