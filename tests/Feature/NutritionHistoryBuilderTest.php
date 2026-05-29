<?php

use App\Models\Meal;
use App\Models\User;
use App\Models\Workout;
use App\Services\NutritionHistoryBuilder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config(['services.gemini.key' => '']);
});

test('it correctly compiles context and returns structured summaries for past 3 days', function () {
    Carbon::setTestNow('2026-05-22 15:40:00'); // Friday

    $user = User::factory()->create([
        'daily_calorie_target' => 2000,
        'protein_target' => 150,
        'carbs_target' => 200,
    ]);

    // 1. Day 1: 2026-05-21 (Yesterday) -> Active workout, good meals
    $workout1 = Workout::create([
        'user_id' => $user->id,
        'date' => '2026-05-21',
        'start_time' => '08:30:00',
        'period' => 'mañana',
        'muscular_groups' => ['pecho', 'triceps'],
        'intensity' => 'alta',
        'duration_minutes' => 60, // 60 * 12 = 720 burned
    ]);

    $meal1 = Meal::create([
        'user_id' => $user->id,
        'description' => 'Almuerzo alto en prote',
        'macros' => ['P' => 50, 'C' => 60, 'G' => 15, 'kcal' => 575],
        'hunger_level' => 'media',
        'eaten_at' => '2026-05-21 13:00:00',
    ]);

    // 2. Day 2: 2026-05-20 (2 days ago) -> Rest day, light meals
    $meal2 = Meal::create([
        'user_id' => $user->id,
        'description' => 'Cena liviana',
        'macros' => ['P' => 30, 'C' => 40, 'G' => 10, 'kcal' => 370],
        'hunger_level' => 'baja',
        'eaten_at' => '2026-05-20 20:30:00',
    ]);

    // 3. Day 3: 2026-05-19 (3 days ago) -> No logs (empty day)

    $builder = app(NutritionHistoryBuilder::class);
    $history = $builder->buildHistory($user);

    expect($history)->toBeArray()->toHaveCount(3);

    // Verify day structures and fallback values
    $yesterday = collect($history)->firstWhere('date', '2026-05-21');
    expect($yesterday)->not->toBeNull()
        ->and($yesterday['summary'])->toContain('50g Proteína')
        ->and($yesterday['summary'])->toContain('60g Carbs')
        ->and($yesterday['summary'])->toContain('Déficit calórico')
        ->and($yesterday['summary'])->toContain('Entrenamiento: Pecho, triceps');

    $twoDaysAgo = collect($history)->firstWhere('date', '2026-05-20');
    expect($twoDaysAgo)->not->toBeNull()
        ->and($twoDaysAgo['summary'])->toContain('30g Proteína')
        ->and($twoDaysAgo['summary'])->toContain('40g Carbs')
        ->and($twoDaysAgo['summary'])->toContain('Sin entrenamiento registrado');

    $threeDaysAgo = collect($history)->firstWhere('date', '2026-05-19');
    expect($threeDaysAgo)->not->toBeNull()
        ->and($threeDaysAgo['summary'])->toContain('Día sin registros de alimentación');

    Carbon::setTestNow(); // Reset
});
