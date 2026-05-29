<?php

use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;

uses(LazilyRefreshDatabase::class);

test('workout endpoints require authentication', function () {
    $this->postJson('/api/workouts/start')->assertStatus(401);
    $this->postJson('/api/workouts/end')->assertStatus(401);
    $this->postJson('/api/workouts/skip')->assertStatus(401);
});

test('user can start workout session successfully', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 15:30:00'); // Monday afternoon

    $response = $this->actingAs($user)
        ->postJson('/api/workouts/start');

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'workout' => ['id', 'user_id', 'date', 'start_time', 'period', 'muscular_groups', 'intensity', 'duration_minutes', 'skipped'],
        ])
        ->assertJsonFragment([
            'date' => '2026-05-25',
            'period' => 'tarde',
            'duration_minutes' => 0,
            'skipped' => false,
        ]);

    $workout = Workout::first();
    expect($workout)->not->toBeNull()
        ->and($workout->user_id)->toBe($user->id)
        ->and($workout->date->toDateString())->toBe('2026-05-25')
        ->and($workout->period)->toBe('tarde')
        ->and($workout->skipped)->toBeFalse();

    Carbon::setTestNow();
});

test('starting workout session twice returns existing active log', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 15:30:00');

    // Start first time
    $this->actingAs($user)->postJson('/api/workouts/start')->assertStatus(201);
    expect(Workout::count())->toBe(1);

    // Start second time
    $response = $this->actingAs($user)->postJson('/api/workouts/start');

    $response->assertStatus(200)
        ->assertJsonFragment([
            'message' => 'Ya tienes una sesión de entrenamiento activa abierta para hoy.',
        ]);

    expect(Workout::count())->toBe(1);

    Carbon::setTestNow();
});

test('user can end active workout successfully with automatic duration calculation', function () {
    $user = User::factory()->create();

    // 1. Start workout at 08:30 (Morning)
    Carbon::setTestNow('2026-05-25 08:30:00');
    $this->actingAs($user)->postJson('/api/workouts/start')->assertStatus(201);

    // 2. End workout at 09:45 (75 minutes duration)
    Carbon::setTestNow('2026-05-25 09:45:00');
    $response = $this->actingAs($user)
        ->postJson('/api/workouts/end', [
            'muscular_groups' => ['Pecho', 'Triceps'],
            'intensity' => 'alta',
        ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'message',
            'workout' => ['id', 'duration_minutes', 'muscular_groups', 'intensity'],
        ])
        ->assertJsonFragment([
            'duration_minutes' => 75,
            'intensity' => 'alta',
        ]);

    $workout = Workout::first();
    expect($workout)->not->toBeNull()
        ->and($workout->user_id)->toBe($user->id)
        ->and($workout->date->toDateString())->toBe('2026-05-25')
        ->and($workout->duration_minutes)->toBe(75)
        ->and($workout->intensity)->toBe('alta')
        ->and($workout->muscular_groups)->toBe(['pecho', 'triceps'])
        ->and($workout->skipped)->toBeFalse();

    Carbon::setTestNow();
});

test('ending workout without starting returns 400', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/workouts/end', [
            'muscular_groups' => ['biceps'],
            'intensity' => 'media',
        ]);

    $response->assertStatus(400)
        ->assertJsonFragment([
            'message' => 'No se encontró ninguna sesión de entrenamiento activa hoy. Por favor, inicia el entrenamiento primero.',
        ]);
});

test('user can skip today\'s workout session successfully', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 18:00:00');

    $response = $this->actingAs($user)
        ->postJson('/api/workouts/skip');

    $response->assertStatus(200)
        ->assertJsonFragment([
            'message' => 'Entrenamiento de hoy registrado como inasistencia/saltado.',
        ]);

    $workout = Workout::first();
    expect($workout)->not->toBeNull()
        ->and($workout->user_id)->toBe($user->id)
        ->and($workout->date->toDateString())->toBe('2026-05-25')
        ->and($workout->skipped)->toBeTrue()
        ->and($workout->duration_minutes)->toBe(0)
        ->and($workout->intensity)->toBe('ninguna')
        ->and($workout->muscular_groups)->toBe([]);

    Carbon::setTestNow();
});

test('skipping training when a workout session was already open updates it to skipped', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 10:00:00');

    // 1. Open session
    $this->actingAs($user)->postJson('/api/workouts/start')->assertStatus(201);
    expect(Workout::count())->toBe(1);

    // 2. Skip session
    $response = $this->actingAs($user)->postJson('/api/workouts/skip');
    $response->assertStatus(200)
        ->assertJsonFragment([
            'message' => 'Entrenamiento de hoy marcado como saltado.',
        ]);

    expect(Workout::count())->toBe(1);

    $workout = Workout::first();
    expect($workout->skipped)->toBeTrue()
        ->and($workout->duration_minutes)->toBe(0)
        ->and($workout->intensity)->toBe('ninguna')
        ->and($workout->muscular_groups)->toBe([]);

    Carbon::setTestNow();
});
