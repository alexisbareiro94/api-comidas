<?php

use App\Models\DailyLog;
use App\Models\User;
use App\Models\WaterLog;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;

uses(LazilyRefreshDatabase::class);

test('water endpoints require authentication', function () {
    $this->postJson('/api/water', ['amount_ml' => 250])->assertStatus(401);
    $this->getJson('/api/water/history')->assertStatus(401);
    $this->deleteJson('/api/water/1')->assertStatus(401);
});

test('user can log water successfully with default values', function () {
    $user = User::factory()->create();
    Carbon::setTestNow('2026-05-25 15:30:00');

    $response = $this->actingAs($user)
        ->postJson('/api/water', [
            'amount_ml' => 500,
        ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'water_log' => ['id', 'user_id', 'amount_ml', 'date', 'logged_at'],
            'daily_total_ml',
        ])
        ->assertJsonFragment([
            'amount_ml' => 500,
            'date' => '2026-05-25',
            'daily_total_ml' => 500,
        ]);

    $this->assertDatabaseHas('water_logs', [
        'user_id' => $user->id,
        'amount_ml' => 500,
        'date' => '2026-05-25',
        'logged_at' => '2026-05-25 15:30:00',
    ]);

    $log = DailyLog::where('user_id', $user->id)->whereDate('date', '2026-05-25')->first();
    expect($log)->not->toBeNull()
        ->and($log->water_ml)->toBe(500)
        ->and($log->last_drink_at->toDateTimeString())->toBe('2026-05-25 15:30:00');

    Carbon::setTestNow();
});

test('user can log water with custom date and time', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/water', [
            'amount_ml' => 700,
            'date' => '2026-05-24',
            'logged_at' => '2026-05-24 10:00:00',
        ]);

    $response->assertStatus(201)
        ->assertJsonFragment([
            'amount_ml' => 700,
            'date' => '2026-05-24',
            'daily_total_ml' => 700,
        ]);

    $log = DailyLog::where('user_id', $user->id)->whereDate('date', '2026-05-24')->first();
    expect($log)->not->toBeNull()
        ->and($log->water_ml)->toBe(700)
        ->and($log->last_drink_at->toDateTimeString())->toBe('2026-05-24 10:00:00');
});

test('subsequent water logs accumulate in daily_logs and update last_drink_at', function () {
    $user = User::factory()->create();

    // 1. Log 300ml at 09:00
    $this->actingAs($user)->postJson('/api/water', [
        'amount_ml' => 300,
        'date' => '2026-05-25',
        'logged_at' => '2026-05-25 09:00:00',
    ])->assertStatus(201);

    // 2. Log 400ml at 12:00
    $response = $this->actingAs($user)->postJson('/api/water', [
        'amount_ml' => 400,
        'date' => '2026-05-25',
        'logged_at' => '2026-05-25 12:00:00',
    ]);

    $response->assertStatus(201)
        ->assertJsonFragment([
            'daily_total_ml' => 700,
        ]);

    $log = DailyLog::where('user_id', $user->id)->whereDate('date', '2026-05-25')->first();
    expect($log)->not->toBeNull()
        ->and($log->water_ml)->toBe(700)
        ->and($log->last_drink_at->toDateTimeString())->toBe('2026-05-25 12:00:00');
});

test('validation constraints for logging water', function () {
    $user = User::factory()->create();

    // Invalid amount
    $this->actingAs($user)->postJson('/api/water', [
        'amount_ml' => -50,
    ])->assertStatus(422);

    // Invalid date format
    $this->actingAs($user)->postJson('/api/water', [
        'amount_ml' => 250,
        'date' => 'invalid-date',
    ])->assertStatus(422);

    // Invalid logged_at format
    $this->actingAs($user)->postJson('/api/water', [
        'amount_ml' => 250,
        'logged_at' => 'invalid-datetime',
    ])->assertStatus(422);
});

test('user can retrieve water logs history', function () {
    $user = User::factory()->create();

    // Create logs across two days
    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 500,
        'date' => '2026-05-24',
        'logged_at' => '2026-05-24 14:00:00',
    ]);

    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 300,
        'date' => '2026-05-25',
        'logged_at' => '2026-05-25 09:30:00',
    ]);

    WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 450,
        'date' => '2026-05-25',
        'logged_at' => '2026-05-25 13:45:00',
    ]);

    // 1. Get all logs history
    $response = $this->actingAs($user)->getJson('/api/water/history');
    $response->assertStatus(200)
        ->assertJsonCount(3, 'water_logs');

    // 2. Get history filtered by specific date
    $responseFilter = $this->actingAs($user)->getJson('/api/water/history?date=2026-05-25');
    $responseFilter->assertStatus(200)
        ->assertJsonCount(2, 'water_logs')
        ->assertJsonFragment([
            'daily_total_ml' => 750,
            'date' => '2026-05-25',
        ]);
});

test('user can delete water log entry and daily total is decremented', function () {
    $user = User::factory()->create();

    $log1 = WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 500,
        'date' => '2026-05-25',
        'logged_at' => '2026-05-25 10:00:00',
    ]);

    $log2 = WaterLog::create([
        'user_id' => $user->id,
        'amount_ml' => 300,
        'date' => '2026-05-25',
        'logged_at' => '2026-05-25 14:00:00',
    ]);

    // Ensure initial daily total is correct
    $log = DailyLog::where('user_id', $user->id)->whereDate('date', '2026-05-25')->first();
    expect($log)->not->toBeNull()
        ->and($log->water_ml)->toBe(800)
        ->and($log->last_drink_at->toDateTimeString())->toBe('2026-05-25 14:00:00');

    // Delete log2
    $response = $this->actingAs($user)->deleteJson("/api/water/{$log2->id}");

    $response->assertStatus(200)
        ->assertJsonFragment([
            'message' => 'Registro de agua eliminado con éxito',
            'daily_total_ml' => 500,
        ]);

    $this->assertDatabaseMissing('water_logs', ['id' => $log2->id]);

    $log->refresh();
    expect($log->water_ml)->toBe(500)
        ->and($log->last_drink_at->toDateTimeString())->toBe('2026-05-25 10:00:00'); // Reverts to previous logged_at
});

test('user cannot delete another user water log', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $log = WaterLog::create([
        'user_id' => $user1->id,
        'amount_ml' => 500,
        'date' => '2026-05-25',
        'logged_at' => '2026-05-25 10:00:00',
    ]);

    $this->actingAs($user2)
        ->deleteJson("/api/water/{$log->id}")
        ->assertStatus(404);

    expect(WaterLog::count())->toBe(1);
});
