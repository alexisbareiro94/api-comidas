<?php

use App\Models\DailyLog;
use App\Models\Meal;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;

uses(LazilyRefreshDatabase::class);

test('creating a meal reactively updates or creates the daily log', function () {
    $user = User::factory()->create();

    $date = '2026-05-22';

    // 1. Create a meal
    $meal = Meal::create([
        'user_id' => $user->id,
        'description' => 'Almuerzo saludable',
        'macros' => ['P' => 30, 'C' => 50, 'G' => 12, 'kcal' => 440],
        'hunger_level' => 'media',
        'eaten_at' => Carbon::parse($date.' 13:00:00'),
    ]);

    $log = DailyLog::where('user_id', $user->id)->whereDate('date', $date)->first();
    expect($log)->not->toBeNull()
        ->and($log->calories_consumed)->toBe(440)
        ->and($log->protein_consumed)->toBe(30)
        ->and($log->carbs_consumed)->toBe(50)
        ->and($log->fat_consumed)->toBe(12);

    // 2. Add another meal on the same day
    Meal::create([
        'user_id' => $user->id,
        'description' => 'Cena proteica',
        'macros' => ['P' => 45, 'C' => 10, 'G' => 15, 'kcal' => 355],
        'hunger_level' => 'media',
        'eaten_at' => Carbon::parse($date.' 21:00:00'),
    ]);

    $log->refresh();
    expect($log->calories_consumed)->toBe(440 + 355)
        ->and($log->protein_consumed)->toBe(30 + 45)
        ->and($log->carbs_consumed)->toBe(50 + 10)
        ->and($log->fat_consumed)->toBe(12 + 15);
});

test('updating meal macros or date reactively updates both daily logs', function () {
    $user = User::factory()->create();

    $date1 = '2026-05-22';
    $date2 = '2026-05-23';

    $meal = Meal::create([
        'user_id' => $user->id,
        'description' => 'Comida de prueba',
        'macros' => ['P' => 20, 'C' => 30, 'G' => 10, 'kcal' => 290],
        'hunger_level' => 'media',
        'eaten_at' => Carbon::parse($date1.' 12:00:00'),
    ]);

    // Update macros
    $meal->update([
        'macros' => ['P' => 25, 'C' => 30, 'G' => 10, 'kcal' => 310],
    ]);

    $log1 = DailyLog::where('user_id', $user->id)->whereDate('date', $date1)->first();
    expect($log1->calories_consumed)->toBe(310)
        ->and($log1->protein_consumed)->toBe(25);

    // Move date to tomorrow
    $meal->update([
        'eaten_at' => Carbon::parse($date2.' 12:00:00'),
    ]);

    $log1->refresh();
    $log2 = DailyLog::where('user_id', $user->id)->whereDate('date', $date2)->first();

    expect($log1->calories_consumed)->toBe(0)
        ->and($log1->protein_consumed)->toBe(0)
        ->and($log2)->not->toBeNull()
        ->and($log2->calories_consumed)->toBe(310)
        ->and($log2->protein_consumed)->toBe(25);
});

test('deleting a meal reactively updates the daily log', function () {
    $user = User::factory()->create();
    $date = '2026-05-22';

    $meal = Meal::create([
        'user_id' => $user->id,
        'description' => 'Desayuno',
        'macros' => ['P' => 15, 'C' => 20, 'G' => 5, 'kcal' => 185],
        'hunger_level' => 'baja',
        'eaten_at' => Carbon::parse($date.' 08:00:00'),
    ]);

    $log = DailyLog::where('user_id', $user->id)->whereDate('date', $date)->first();
    expect($log->calories_consumed)->toBe(185);

    $meal->delete();

    $log->refresh();
    expect($log->calories_consumed)->toBe(0)
        ->and($log->protein_consumed)->toBe(0);
});

test('creating or deleting a workout reactively updates calories burned', function () {
    $user = User::factory()->create();
    $date = '2026-05-22';

    // 1. Alta intensity (12 kcal/min)
    $workout1 = Workout::create([
        'user_id' => $user->id,
        'date' => $date,
        'start_time' => '08:00:00',
        'period' => 'mañana',
        'muscular_groups' => ['piernas'],
        'intensity' => 'alta',
        'duration_minutes' => 60, // 60 * 12 = 720
    ]);

    $log = DailyLog::where('user_id', $user->id)->whereDate('date', $date)->first();
    expect($log)->not->toBeNull()
        ->and($log->calories_burned)->toBe(720);

    // 2. Media intensity (9 kcal/min)
    $workout2 = Workout::create([
        'user_id' => $user->id,
        'date' => $date,
        'start_time' => '18:00:00',
        'period' => 'tarde',
        'muscular_groups' => ['brazos'],
        'intensity' => 'media',
        'duration_minutes' => 45, // 45 * 9 = 405
    ]);

    $log->refresh();
    expect($log->calories_burned)->toBe(720 + 405);

    // 3. Delete workout
    $workout1->delete();

    $log->refresh();
    expect($log->calories_burned)->toBe(405);
});
