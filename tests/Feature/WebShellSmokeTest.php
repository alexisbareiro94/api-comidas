<?php

use App\Models\SleepLog;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;

uses(LazilyRefreshDatabase::class);

test('root redirects to dashboard', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/');

    $response->assertRedirect(route('dashboard'));
});

test('smoke test: visiting all main web views loads successfully', function () {
    $user = User::factory()->create();

    $routes = [
        '/dashboard',
        '/meals',
        '/meals/create',
        '/water',
        '/sleep',
        '/workouts',
        '/pantry',
        '/assistant/chat',
    ];

    foreach ($routes as $route) {
        $response = $this->actingAs($user)->get($route);
        $response->assertSuccessful();
    }
});

test('web: user can log water consumption via web form and gets redirected', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 15:30:00');

    $response = $this->actingAs($user)
        ->post('/water', [
            'amount_ml' => 350,
        ]);

    $response->assertRedirect(route('water.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('water_logs', [
        'user_id' => $user->id,
        'amount_ml' => 350,
        'date' => '2026-05-25',
    ]);

    Carbon::setTestNow();
});

test('web: user can start and end workout session via web form and gets redirected', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 08:30:00');

    // 1. Start workout
    $response = $this->actingAs($user)
        ->post('/workouts/start');

    $response->assertRedirect(route('workouts.index'))
        ->assertSessionHasNoErrors();

    $workout = Workout::first();
    expect($workout)->not->toBeNull()
        ->and($workout->duration_minutes)->toBe(0)
        ->and($workout->skipped)->toBeFalse();

    // 2. End workout at 09:45
    Carbon::setTestNow('2026-05-25 09:45:00');
    $response2 = $this->actingAs($user)
        ->post('/workouts/end', [
            'muscular_groups' => ['espalda', 'core'],
            'intensity' => 'alta',
        ]);

    $response2->assertRedirect(route('workouts.index'))
        ->assertSessionHasNoErrors();

    $workout->refresh();
    expect($workout->duration_minutes)->toBe(75)
        ->and($workout->intensity)->toBe('alta')
        ->and($workout->muscular_groups)->toBe(['espalda', 'core']);

    Carbon::setTestNow();
});

test('web: user can start and end sleep session via web form and gets redirected', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 23:00:00');

    // 1. Start sleep
    $response = $this->actingAs($user)
        ->post('/sleep/start');

    $response->assertRedirect(route('sleep.index'))
        ->assertSessionHasNoErrors();

    $sleep = SleepLog::first();
    expect($sleep)->not->toBeNull()
        ->and($sleep->woke_up_at)->toBeNull();

    // 2. Wake up next morning at 07:00 AM (480 minutes)
    Carbon::setTestNow('2026-05-26 07:00:00');
    $response2 = $this->actingAs($user)
        ->post('/sleep/end', [
            'quality' => 'excelente',
        ]);

    $response2->assertRedirect(route('sleep.index'))
        ->assertSessionHasNoErrors();

    $sleep->refresh();
    expect($sleep->duration_minutes)->toBe(480)
        ->and($sleep->quality)->toBe('excelente')
        ->and($sleep->woke_up_at->toDateTimeString())->toBe('2026-05-26 07:00:00');

    Carbon::setTestNow();
});

test('web: user can update profile configuration via web form and gets redirected', function () {
    $user = User::factory()->create([
        'daily_calorie_target' => 2000,
    ]);

    $response = $this->actingAs($user)
        ->put('/profile/config', [
            'weight_kg' => 82.5,
            'height_cm' => 182.0,
            'age' => 32,
            'gender' => 'male',
            'target' => 'muscle_gain',
            'daily_calorie_target' => 2600,
            'protein_target' => 170,
            'carbs_target' => 300,
            'fats_target' => 80,
            'training_days' => ['lunes', 'martes', 'jueves'],
            'preferred_training_time' => '19:30',
            'sleep_time' => '23:30',
            'wake_time' => '07:30',
        ]);

    $response->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->weight_kg)->toBe(82.5)
        ->and($user->height_cm)->toBe(182.0)
        ->and($user->age)->toBe(32)
        ->and($user->daily_calorie_target)->toBe(2600)
        ->and($user->training_days)->toBe(['lunes', 'martes', 'jueves'])
        ->and($user->preferred_training_time)->toBe('19:30');
});
