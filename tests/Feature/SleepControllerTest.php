<?php

use App\Models\SleepLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;

uses(LazilyRefreshDatabase::class);

test('user can start sleep successfully', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 23:00:00');

    $response = $this->actingAs($user)
        ->post('/sleep/start');

    $response->assertRedirect('/sleep')
        ->assertSessionHas('success', '¡Has iniciado tu descanso! Que descanses bien 🌙');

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
    $this->actingAs($user)->post('/sleep/start')->assertRedirect('/sleep');
    expect(SleepLog::count())->toBe(1);

    // Start second time
    $response = $this->actingAs($user)->post('/sleep/start');

    $response->assertRedirect('/sleep')
        ->assertSessionHas('error', 'Ya tienes un registro de descanso activo abierto.');

    // Database count should still be 1
    expect(SleepLog::count())->toBe(1);

    Carbon::setTestNow();
});

test('user can end sleep successfully and duration is calculated', function () {
    $user = User::factory()->create();

    // 1. Start sleep at 22:00
    Carbon::setTestNow('2026-05-25 22:00:00');
    $this->actingAs($user)->post('/sleep/start')->assertRedirect('/sleep');

    // 2. End sleep at 06:00 next morning (8 hours = 480 mins)
    Carbon::setTestNow('2026-05-26 06:00:00');
    $response = $this->actingAs($user)
        ->post('/sleep/end', [
            'quality' => 'excelente',
        ]);

    $response->assertRedirect('/sleep')
        ->assertSessionHas('success', '¡Sueño registrado con éxito! Recuperación completada ⚡');

    $this->assertDatabaseHas('sleep_logs', [
        'user_id' => $user->id,
        'went_to_sleep_at' => '2026-05-25 22:00:00',
        'woke_up_at' => '2026-05-26 06:00:00',
        'duration_minutes' => 480,
        'quality' => 'excelente',
    ]);

    Carbon::setTestNow();
});

test('ending sleep without an open log returns error redirect', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post('/sleep/end', [
            'quality' => 'buena',
        ]);

    $response->assertRedirect('/sleep')
        ->assertSessionHas('error', 'No se encontró ningún registro de sueño activo para finalizar.');
});

test('user can retrieve completed sleep history via json', function () {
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
        ->getJson('/sleep/history');

    $response->assertStatus(200)
        ->assertJsonCount(2, 'sleep_logs');
});
