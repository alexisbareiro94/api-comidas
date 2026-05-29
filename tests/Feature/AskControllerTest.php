<?php

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('it requires authentication for POST /api/ask', function () {
    $response = $this->postJson('/api/ask', [
        'pregunta_usuario' => '¿Qué debería comer ahora?',
    ]);

    $response->assertStatus(401);
});

test('it validates request parameters for POST /api/ask', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->postJson('/api/ask', [
        // 'pregunta_usuario' is missing
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['pregunta_usuario']);
});

test('it successfully processes POST /api/ask and returns recommendation', function () {
    config(['services.gemini.key' => 'fake-gemini-key']);

    $user = User::factory()->create();
    UserProfile::create([
        'user_id' => $user->id,
        'peso_kg' => 80.0,
        'altura_cm' => 180.0,
        'objetivo' => 'fat_loss',
        'calorias_objetivo' => 2000,
        'proteina_objetivo_g' => 150,
    ]);

    $this->actingAs($user);

    $response = $this->postJson('/api/ask', [
        'pregunta_usuario' => '¿Es bueno comer banana ahora?',
        'hambre' => 'alta',
    ]);

    $response->assertStatus(200)
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
});

test('it returns debug context when debug parameter is passed to POST /api/ask', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->postJson('/api/ask?debug=true', [
        'pregunta_usuario' => '¿Es bueno comer banana ahora?',
        'hambre' => 'alta',
    ]);

    $response->assertStatus(200)
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonStructure([
            'llm_provider',
            'llm_model',
            'user_question',
            'hunger_level',
            'compiled_context' => [
                'user_profile',
                'history',
                'today',
                'current_status',
                'restrictions',
            ],
            'food_map_reference',
            'final_system_prompt',
        ]);
});
