<?php

use App\Models\SleepLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;

uses(LazilyRefreshDatabase::class);

test('sleep endpoints require authentication', function () {
    $this->postJson('/api/sleep/start')->assertStatus(401);
    $this->postJson('/api/sleep/end')->assertStatus(401);
    $this->getJson('/api/sleep/history')->assertStatus(401);
});

test('user can start sleep successfully', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 23:00:00');

    $response = $this->actingAs($user)
        ->postJson('/api/sleep/start');

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'sleep_log' => ['id', 'user_id', 'went_to_sleep_at', 'woke_up_at', 'duration_minutes', 'quality'],
        ]);

    $this->assertDatabaseHas('sleep_logs', [
        'user_id' => $user->id,
        'went_to_sleep_at' => '2026-05-25 23:00:00',
        'woke_up_at' => null,
    ]);

    Carbon::setTestNow();
});

test('user starting sleep twice returns existing open log', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 23:00:00');

    // Start first time
    $this->actingAs($user)->postJson('/api/sleep/start')->assertStatus(201);
    expect(SleepLog::count())->toBe(1);

    // Start second time
    $response = $this->actingAs($user)->postJson('/api/sleep/start');

    $response->assertStatus(200)
        ->assertJsonFragment([
            'message' => 'Ya tienes un registro de sueño activo abierto.',
        ]);

    // Database count should still be 1
    expect(SleepLog::count())->toBe(1);

    Carbon::setTestNow();
});

test('user can end sleep successfully and duration is calculated', function () {
    $user = User::factory()->create();

    // 1. Start sleep at 22:00
    Carbon::setTestNow('2026-05-25 22:00:00');
    $this->actingAs($user)->postJson('/api/sleep/start')->assertStatus(201);

    // 2. End sleep at 06:00 next morning (8 hours = 480 mins)
    Carbon::setTestNow('2026-05-26 06:00:00');
    $response = $this->actingAs($user)
        ->postJson('/api/sleep/end', [
            'quality' => 'excelente',
        ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'message',
            'sleep_log' => ['id', 'woke_up_at', 'duration_minutes', 'quality'],
        ])
        ->assertJsonFragment([
            'duration_minutes' => 480,
            'quality' => 'excelente',
        ]);

    $this->assertDatabaseHas('sleep_logs', [
        'user_id' => $user->id,
        'went_to_sleep_at' => '2026-05-25 22:00:00',
        'woke_up_at' => '2026-05-26 06:00:00',
        'duration_minutes' => 480,
        'quality' => 'excelente',
    ]);

    Carbon::setTestNow();
});

test('ending sleep without an open log returns 400', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/sleep/end', [
            'quality' => 'buena',
        ]);

    $response->assertStatus(400)
        ->assertJsonFragment([
            'message' => 'No se encontró ningún registro de sueño activo para finalizar. Por favor, inicia el sueño primero.',
        ]);
});

test('user can retrieve completed sleep history', function () {
    $user = User::factory()->create();

    // Create 3 completed sleep logs
    SleepLog::create([
        'user_id' => $user->id,
        'date' => '2026-05-23',
        'went_to_sleep_at' => '2026-05-22 23:00:00',
        'woke_up_at' => '2026-05-23 07:00:00',
        'duration_minutes' => 480,
        'quality' => 'buena',
    ]);

    SleepLog::create([
        'user_id' => $user->id,
        'date' => '2026-05-24',
        'went_to_sleep_at' => '2026-05-23 22:30:00',
        'woke_up_at' => '2026-05-24 07:15:00',
        'duration_minutes' => 525,
        'quality' => 'excelente',
    ]);

    $response = $this->actingAs($user)
        ->getJson('/api/sleep/history');

    $response->assertStatus(200)
        ->assertJsonCount(2, 'sleep_logs');
});
