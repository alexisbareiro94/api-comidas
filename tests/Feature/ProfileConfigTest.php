<?php

use App\Models\Food;
use App\Models\User;
use App\Models\UserAllergy;
use App\Models\UserDislikedFood;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

test('profile config endpoints require authentication', function () {
    $this->getJson('/api/profile/config')->assertStatus(401);
    $this->putJson('/api/profile/config', [])->assertStatus(401);
});

test('user can retrieve empty/default profile configuration', function () {
    $user = User::factory()->create([
        'regular_supplements' => null,
    ]);

    $response = $this->actingAs($user)
        ->getJson('/api/profile/config');

    $response->assertStatus(200)
        ->assertJson([
            'allergies' => [],
            'disliked_foods' => [],
            'regular_supplements' => [],
        ]);
});

test('user can sync profile configuration successfully', function () {
    $user = User::factory()->create([
        'regular_supplements' => ['proteina'],
    ]);

    // Create a pre-existing food to test matching
    $preExistingFood = Food::create([
        'name' => 'cebolla',
        'calories' => 40,
        'protein' => 1.1,
        'carbs' => 9.3,
        'fats' => 0.1,
        'default_grams' => 100,
    ]);

    // Setup initial data we want to overwrite
    UserAllergy::create([
        'user_id' => $user->id,
        'name' => 'mariscos',
    ]);
    UserDislikedFood::create([
        'user_id' => $user->id,
        'food_id' => $preExistingFood->id,
    ]);

    // Perform PUT to sync new configurations
    $response = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'allergies' => ['lactosa', 'maní'],
            'disliked_foods' => ['cebolla', 'hígado'], // "cebolla" exists, "hígado" does not
            'regular_supplements' => ['creatina', 'glutamina'],
        ]);

    $response->assertStatus(200)
        ->assertJson([
            'message' => 'Configuración de perfil actualizada con éxito',
            'allergies' => ['lactosa', 'maní'],
            'disliked_foods' => ['cebolla', 'hígado'],
            'regular_supplements' => ['creatina', 'glutamina'],
        ]);

    // Verify UserAllergies synced correctly
    $this->assertDatabaseHas('user_allergies', [
        'user_id' => $user->id,
        'name' => 'lactosa',
    ]);
    $this->assertDatabaseHas('user_allergies', [
        'user_id' => $user->id,
        'name' => 'maní',
    ]);
    $this->assertDatabaseMissing('user_allergies', [
        'user_id' => $user->id,
        'name' => 'mariscos',
    ]);

    // Verify placeholder food got created for "hígado"
    $this->assertDatabaseHas('foods', [
        'name' => 'hígado',
        'calories' => 0,
    ]);

    // Verify UserDislikedFoods synced correctly
    $this->assertDatabaseHas('user_disliked_foods', [
        'user_id' => $user->id,
        'food_id' => $preExistingFood->id,
    ]);
    $this->assertDatabaseHas('user_disliked_foods', [
        'user_id' => $user->id,
        'food_id' => Food::where('name', 'hígado')->first()->id,
    ]);

    // Verify User regular_supplements updated
    $user->refresh();
    expect($user->regular_supplements)->toEqual(['creatina', 'glutamina']);
});

test('profile config update validates parameters', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'allergies' => 'not-an-array',
        ]);

    $response->assertStatus(422)
        ->assertJsonStructure(['message', 'errors' => ['allergies']]);
});

test('user can update training and physical profile parameters successfully', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'weight_kg' => 80.5,
            'height_cm' => 180.0,
            'age' => 28,
            'gender' => 'hombre',
            'target' => 'muscle_gain',
            'daily_calorie_target' => 2500,
            'protein_target' => 160,
            'carbs_target' => 250,
            'training_days' => ['lunes', 'miércoles', 'viernes'],
            'preferred_training_time' => '07:30',
        ]);

    $response->assertStatus(200)
        ->assertJsonFragment([
            'weight_kg' => 80.5,
            'height_cm' => 180.0,
            'age' => 28,
            'gender' => 'male',
            'target' => 'muscle_gain',
            'daily_calorie_target' => 2500,
            'protein_target' => 160,
            'carbs_target' => 250,
            'training_days' => ['lunes', 'miércoles', 'viernes'],
            'preferred_training_time' => '07:30',
        ]);

    // Verify User table direct columns updated
    $user->refresh();
    expect($user->weight_kg)->toBe(80.5)
        ->and($user->height_cm)->toBe(180.0)
        ->and($user->age)->toBe(28)
        ->and($user->gender)->toBe('male')
        ->and($user->target)->toBe('muscle_gain')
        ->and($user->daily_calorie_target)->toBe(2500)
        ->and($user->protein_target)->toBe(160)
        ->and($user->carbs_target)->toBe(250)
        ->and($user->training_days)->toEqual(['lunes', 'miércoles', 'viernes'])
        ->and($user->preferred_training_time)->toBe('07:30');

    // Verify UserProfile legacy table synced too
    $profile = $user->profile;
    expect($profile)->not->toBeNull()
        ->and((float) $profile->peso_kg)->toBe(80.5)
        ->and((float) $profile->altura_cm)->toBe(180.0)
        ->and($profile->objetivo)->toBe('musculatura')
        ->and($profile->calorias_objetivo)->toBe(2500)
        ->and($profile->proteina_objetivo_g)->toBe(160);
});

test('user can update day-specific training times successfully', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'training_days' => [
                'lunes' => '20:00',
                'martes' => '20:00',
                'miércoles' => '08:00',
                'viernes' => '08:00',
            ],
        ]);

    $response->assertStatus(200)
        ->assertJsonFragment([
            'training_days' => [
                'lunes' => '20:00',
                'martes' => '20:00',
                'miércoles' => '08:00',
                'viernes' => '08:00',
            ],
        ]);

    $user->refresh();
    expect($user->training_days)->toEqual([
        'lunes' => '20:00',
        'martes' => '20:00',
        'miércoles' => '08:00',
        'viernes' => '08:00',
    ]);
});

test('it validates associative training days keys and values', function () {
    $user = User::factory()->create();

    // Invalid day name
    $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'training_days' => [
                'funday' => '20:00',
            ],
        ])
        ->assertStatus(422)
        ->assertJsonFragment([
            'errors' => [
                'training_days' => ["El día 'funday' no es un día de la semana válido."],
            ],
        ]);

    // Invalid time format
    $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'training_days' => [
                'lunes' => '9pm',
            ],
        ])
        ->assertStatus(422)
        ->assertJsonFragment([
            'errors' => [
                'training_days' => ["La hora '9pm' para el día 'lunes' debe estar en formato HH:MM."],
            ],
        ]);
});

test('user can update fats_target manually successfully', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'weight_kg' => 75.0,
            'height_cm' => 175.0,
            'target' => 'maintenance',
            'daily_calorie_target' => 2000,
            'protein_target' => 140,
            'carbs_target' => 200,
            'fats_target' => 70,
        ]);

    $response->assertStatus(200)
        ->assertJsonFragment([
            'daily_calorie_target' => 2000,
            'protein_target' => 140,
            'carbs_target' => 200,
            'fats_target' => 70,
        ]);

    $user->refresh();
    expect($user->fats_target)->toBe(70);

    $profile = $user->profile;
    expect($profile->grasas_objetivo_g)->toBe(70);
});

test('it calculates macros automatically using IA successfully', function () {
    $user = User::factory()->create();

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => '{"daily_calorie_target": 2900, "protein_target": 180, "carbs_target": 350, "fats_target": 85}'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'weight_kg' => 85.0,
            'height_cm' => 180.0,
            'age' => 25,
            'target' => 'muscle_gain',
            'calculate_macros_with_ia' => true,
        ]);

    $response->assertStatus(200)
        ->assertJsonFragment([
            'daily_calorie_target' => 2900,
            'protein_target' => 180,
            'carbs_target' => 350,
            'fats_target' => 85,
        ]);

    $user->refresh();
    expect($user->daily_calorie_target)->toBe(2900)
        ->and($user->protein_target)->toBe(180)
        ->and($user->carbs_target)->toBe(350)
        ->and($user->fats_target)->toBe(85);

    $profile = $user->profile;
    expect($profile->grasas_objetivo_g)->toBe(85);
});

test('it falls back to local math calculation when IA fails during macro calculation', function () {
    $user = User::factory()->create();

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response('Server Error', 500),
    ]);

    $response = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'weight_kg' => 80.0,
            'height_cm' => 180.0,
            'age' => 30,
            'target' => 'fat_loss',
            'calculate_macros_with_ia' => true,
        ]);

    $response->assertStatus(200);

    $user->refresh();
    expect($user->daily_calorie_target)->toBeGreaterThan(1000)
        ->and($user->protein_target)->toBeGreaterThan(50)
        ->and($user->fats_target)->toBeGreaterThan(20);

    $profile = $user->profile;
    expect($profile->grasas_objetivo_g)->toBe($user->fats_target);
});

test('it validates that physical parameters are present when calculate_macros_with_ia is true', function () {
    $user = User::factory()->create([
        'weight_kg' => null,
        'height_cm' => null,
        'age' => null,
        'target' => null,
    ]);

    $response = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'calculate_macros_with_ia' => true,
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['calculate_macros_with_ia']);
});

test('user can update sleep and wake-up times successfully', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'sleep_time' => '22:30',
            'wake_time' => '06:15',
        ]);

    $response->assertStatus(200)
        ->assertJsonFragment([
            'sleep_time' => '22:30',
            'wake_time' => '06:15',
        ]);

    $user->refresh();
    expect($user->sleep_time)->toBe('22:30')
        ->and($user->wake_time)->toBe('06:15');

    $profile = $user->profile;
    expect($profile->hora_dormir)->toBe('22:30')
        ->and($profile->hora_levantarse)->toBe('06:15');
});

test('it validates sleep_time and wake_time format', function () {
    $user = User::factory()->create();

    // Invalid format test
    $response = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'sleep_time' => '10pm',
            'wake_time' => '08:00',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['sleep_time']);

    $response2 = $this->actingAs($user)
        ->putJson('/api/profile/config', [
            'sleep_time' => '22:00',
            'wake_time' => '8:00',
        ]);

    $response2->assertStatus(422)
        ->assertJsonValidationErrors(['wake_time']);
});
