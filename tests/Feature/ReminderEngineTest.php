<?php

use App\Models\Meal;
use App\Models\Reminder;
use App\Models\SleepLog;
use App\Models\User;
use App\Models\WaterLog;
use App\Models\Workout;
use App\Services\ReminderEngine;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config(['services.gemini.key' => '']);
});

test('it triggers meal inactivity reminder after 5 hours of no food during waking hours', function () {
    Carbon::setTestNow('2026-05-22 14:00:00');

    $user = User::factory()->create();

    // Prevent hydration inactivity from triggering by logging water
    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 3000,
        'date' => '2026-05-22',
        'logged_at' => '2026-05-22 13:50:00',
    ]);

    // Last meal eaten 5.5 hours ago
    Meal::create([
        'user_id' => $user->id,
        'description' => 'Desayuno',
        'macros' => ['P' => 20, 'C' => 30, 'G' => 5, 'kcal' => 245],
        'hunger_level' => 'baja',
        'eaten_at' => '2026-05-22 08:30:00',
    ]);

    $engine = app(ReminderEngine::class);
    $reminders = $engine->checkUser($user);

    expect($reminders)->toHaveCount(1)
        ->and($reminders[0]->type)->toBe('meal_inactivity')
        ->and($reminders[0]->message)->toContain('Llevas 5 horas sin comer')
        ->and(Reminder::count())->toBe(1);

    Carbon::setTestNow();
});

test('it triggers low protein reminder after 16:00 if workout today and protein under 60%', function () {
    Carbon::setTestNow('2026-05-22 17:00:00');

    $user = User::factory()->create([
        'protein_target' => 150,
    ]);

    Workout::create([
        'user_id' => $user->id,
        'date' => '2026-05-22',
        'start_time' => '08:00:00',
        'period' => 'mañana',
        'muscular_groups' => ['piernas'],
        'intensity' => 'alta',
        'duration_minutes' => 60,
    ]);

    // Protein consumed is 50g (under 90g, which is 60% of 150g)
    Meal::create([
        'user_id' => $user->id,
        'description' => 'Almuerzo con poca prote',
        'macros' => ['P' => 50, 'C' => 60, 'G' => 10, 'kcal' => 530],
        'hunger_level' => 'media',
        'eaten_at' => '2026-05-22 13:00:00',
    ]);

    // Prevent hydration inactivity
    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 3000,
        'date' => '2026-05-22',
        'logged_at' => '2026-05-22 16:50:00',
    ]);

    $engine = app(ReminderEngine::class);
    $reminders = $engine->checkUser($user);

    // Should trigger low protein
    $proteinReminder = collect($reminders)->firstWhere('type', 'low_protein');
    expect($proteinReminder)->not->toBeNull()
        ->and($proteinReminder->message)->toContain('Entrenaste hoy pero solo has consumido 50g de proteína');

    Carbon::setTestNow();
});

test('it triggers low carbs reminder after 18:00 if carbs under 50%', function () {
    Carbon::setTestNow('2026-05-22 19:00:00');

    $user = User::factory()->create([
        'carbs_target' => 200,
    ]);

    // Carbs consumed is 80g (under 100g, which is 50% of 200g)
    Meal::create([
        'user_id' => $user->id,
        'description' => 'Comida baja en carbos',
        'macros' => ['P' => 40, 'C' => 80, 'G' => 10, 'kcal' => 570],
        'hunger_level' => 'media',
        'eaten_at' => '2026-05-22 13:00:00',
    ]);

    // Prevent hydration inactivity
    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 3000,
        'date' => '2026-05-22',
        'logged_at' => '2026-05-22 18:50:00',
    ]);

    $engine = app(ReminderEngine::class);
    $reminders = $engine->checkUser($user);

    $carbsReminder = collect($reminders)->firstWhere('type', 'low_carbs');
    expect($carbsReminder)->not->toBeNull()
        ->and($carbsReminder->message)->toContain('Es tarde y solo has consumido 80g de carbohidratos');

    Carbon::setTestNow();
});

test('it does not trigger reminders outside waking hours or due to spam limits', function () {
    // 1. Outside waking hours (03:00)
    Carbon::setTestNow('2026-05-22 03:00:00');

    $user = User::factory()->create();
    Meal::create([
        'user_id' => $user->id,
        'description' => 'Cena',
        'macros' => ['P' => 20, 'C' => 30, 'G' => 5, 'kcal' => 245],
        'hunger_level' => 'baja',
        'eaten_at' => '2026-05-21 21:00:00', // 6 hours ago
    ]);

    $engine = app(ReminderEngine::class);
    $reminders = $engine->checkUser($user);

    expect($reminders)->toHaveCount(0);

    // 2. Spam limit verification during waking hours
    Carbon::setTestNow('2026-05-22 14:00:00');

    // Prevent hydration inactivity from triggering
    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 3000,
        'date' => '2026-05-22',
        'logged_at' => '2026-05-22 13:50:00',
    ]);

    $remindersFirstCall = $engine->checkUser($user);
    expect($remindersFirstCall)->toHaveCount(1);

    // Second call immediately after should NOT trigger due to spam limits
    $remindersSecondCall = $engine->checkUser($user);
    expect($remindersSecondCall)->toHaveCount(0);

    Carbon::setTestNow();
});

test('Artisan command scan works successfully', function () {
    $user = User::factory()->create();

    // Check check-reminders command execution
    Artisan::call('app:check-reminders');

    $output = Artisan::output();
    expect($output)->toContain('Checking reminders for 1 users')
        ->and($output)->toContain('Done! Triggered');
});

test('it does not trigger reminders during the users custom sleep window', function () {
    // 1. Sleep window crossing midnight: sleep 22:00 to 06:00, checking at 01:00 AM
    Carbon::setTestNow('2026-05-22 01:00:00');

    $user = User::factory()->create([
        'sleep_time' => '22:00',
        'wake_time' => '06:00',
    ]);

    // Meal eaten 6 hours ago (waking logic would usually trigger meal_inactivity, but sleep should block)
    Meal::create([
        'user_id' => $user->id,
        'description' => 'Cena',
        'macros' => ['P' => 20, 'C' => 30, 'G' => 5, 'kcal' => 245],
        'hunger_level' => 'baja',
        'eaten_at' => '2026-05-21 19:00:00',
    ]);

    $engine = app(ReminderEngine::class);
    $reminders = $engine->checkUser($user);

    expect($reminders)->toHaveCount(0);

    // 2. Sleep window NOT crossing midnight: sleep 01:00 to 08:00, checking at 03:00 AM
    Carbon::setTestNow('2026-05-22 03:00:00');
    $user->update([
        'sleep_time' => '01:00',
        'wake_time' => '08:00',
    ]);

    $reminders2 = $engine->checkUser($user);
    expect($reminders2)->toHaveCount(0);

    // 3. Outside sleep window (waking hours): sleep 23:00 to 07:00, checking at 14:00 (2:00 PM)
    Carbon::setTestNow('2026-05-22 14:00:00');
    $user->update([
        'sleep_time' => '23:00',
        'wake_time' => '07:00',
    ]);

    // Prevent hydration inactivity from triggering
    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 3000,
        'date' => '2026-05-22',
        'logged_at' => '2026-05-22 13:50:00',
    ]);

    $reminders3 = $engine->checkUser($user);
    expect($reminders3)->toHaveCount(1)
        ->and($reminders3[0]->type)->toBe('meal_inactivity');

    Carbon::setTestNow();
});

test('it triggers reminders during sleep window if user already woke up today', function () {
    // Checking at 06:00 AM (which is inside the static sleep window 22:00 - 07:00)
    Carbon::setTestNow('2026-05-22 06:00:00');

    $user = User::factory()->create([
        'sleep_time' => '22:00',
        'wake_time' => '07:00',
    ]);

    // Create a completed sleep log showing the user woke up today at 05:30 AM
    SleepLog::create([
        'user_id' => $user->id,
        'date' => '2026-05-22',
        'went_to_sleep_at' => '2026-05-21 21:30:00',
        'woke_up_at' => '2026-05-22 05:30:00',
        'duration_minutes' => 480,
        'quality' => 'buena',
    ]);

    // Last meal eaten 6 hours ago (00:00 midnight)
    Meal::create([
        'user_id' => $user->id,
        'description' => 'Merienda nocturna',
        'macros' => ['P' => 20, 'C' => 30, 'G' => 5, 'kcal' => 245],
        'hunger_level' => 'baja',
        'eaten_at' => '2026-05-22 00:00:00',
    ]);

    // Should trigger meal inactivity because the user is already awake!
    $engine = app(ReminderEngine::class);
    $reminders = $engine->checkUser($user);

    expect($reminders)->toHaveCount(1)
        ->and($reminders[0]->type)->toBe('meal_inactivity');

    Carbon::setTestNow();
});

test('it triggers hydration inactivity reminder after 3 hours of no water during waking hours', function () {
    Carbon::setTestNow('2026-05-22 14:00:00');

    $user = User::factory()->create([
        'wake_time' => '07:00',
    ]);

    // Scenario A: No water logged today yet (and it is 14:00, 7 hours since wake_time)
    $engine = app(ReminderEngine::class);
    $reminders = $engine->checkUser($user);

    expect($reminders)->toHaveCount(1)
        ->and($reminders[0]->type)->toBe('hydration_inactivity')
        ->and($reminders[0]->message)->toContain('Llevas más de 3 horas sin tomar agua')
        ->and(Reminder::count())->toBe(1);

    // Clear reminders
    Reminder::truncate();

    // Scenario B: Water logged 3.5 hours ago (10:30) - automatically triggers observer
    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 250,
        'date' => '2026-05-22',
        'logged_at' => '2026-05-22 10:30:00',
    ]);

    $reminders2 = $engine->checkUser($user);
    expect($reminders2)->toHaveCount(1)
        ->and($reminders2[0]->type)->toBe('hydration_inactivity')
        ->and(Reminder::count())->toBe(1);

    // Clear reminders
    Reminder::truncate();

    // Scenario C: Water logged 1 hour ago (13:00) - automatically triggers observer
    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 250,
        'date' => '2026-05-22',
        'logged_at' => '2026-05-22 13:00:00',
    ]);

    $reminders3 = $engine->checkUser($user);
    expect($reminders3)->toHaveCount(0);

    Carbon::setTestNow();
});

test('it triggers sleep reminder within 30 minutes before sleep_time if no sleep logged today', function () {
    Carbon::setTestNow('2026-05-22 22:45:00');

    $user = User::factory()->create([
        'sleep_time' => '23:00',
        'wake_time' => '07:00',
    ]);

    // Prevent meal inactivity and low carbs from triggering
    Meal::create([
        'user_id' => $user->id,
        'description' => 'Cena',
        'macros' => ['P' => 30, 'C' => 120, 'G' => 10, 'kcal' => 690],
        'hunger_level' => 'baja',
        'eaten_at' => '2026-05-22 22:00:00',
    ]);

    // Prevent hydration inactivity from triggering
    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 3000,
        'date' => '2026-05-22',
        'logged_at' => '2026-05-22 22:30:00',
    ]);

    $engine = app(ReminderEngine::class);
    $reminders = $engine->checkUser($user);

    expect($reminders)->toHaveCount(1)
        ->and($reminders[0]->type)->toBe('sleep_reminder')
        ->and($reminders[0]->message)->toContain('Se acerca tu hora de dormir')
        ->and(Reminder::count())->toBe(1);

    // Clear reminders
    Reminder::truncate();

    // If sleep log already exists, it should not trigger
    SleepLog::create([
        'user_id' => $user->id,
        'date' => '2026-05-22',
        'went_to_sleep_at' => '2026-05-22 22:30:00',
    ]);

    $reminders2 = $engine->checkUser($user);
    expect($reminders2)->toHaveCount(0);

    Carbon::setTestNow();
});
