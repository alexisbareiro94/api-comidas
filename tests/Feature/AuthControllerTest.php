<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

test('user can register successfully and profile is auto created', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Alexis',
        'email' => 'alexis@example.com',
        'password' => 'password123',
        'peso_kg' => 75.5,
        'altura_cm' => 175.0,
        'objetivo' => 'musculatura',
    ]);

    $response->assertStatus(210) // 210 custom status
        ->assertJsonStructure([
            'message',
            'user' => ['id', 'name', 'email', 'profile'],
            'access_token',
            'token_type',
        ]);

    $this->assertDatabaseHas('users', [
        'email' => 'alexis@example.com',
    ]);

    $this->assertDatabaseHas('user_profiles', [
        'peso_kg' => 75.5,
        'altura_cm' => 175.0,
        'objetivo' => 'musculatura',
    ]);
});

test('user can login successfully with correct credentials', function () {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'login@example.com',
        'password' => 'secret123',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'message',
            'user',
            'access_token',
        ]);
});

test('user cannot login with incorrect credentials', function () {
    $user = User::factory()->create([
        'email' => 'wrong@example.com',
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'wrong@example.com',
        'password' => 'wrongpassword',
    ]);

    $response->assertStatus(401)
        ->assertJsonFragment(['message' => 'Credenciales inválidas']);
});

test('user can logout successfully revoking token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test_token')->plainTextToken;

    // Logout request with bearer token
    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->postJson('/api/logout');

    $response->assertStatus(200)
        ->assertJsonFragment(['message' => 'Sesión cerrada con éxito']);

    // Next request with same token should be rejected (401)
    Auth::forgetGuards();

    $rejectedResponse = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/user');

    $rejectedResponse->assertStatus(401);
});
