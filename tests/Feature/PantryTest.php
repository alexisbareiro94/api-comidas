<?php

use App\Models\DailyLog;
use App\Models\Food;
use App\Models\FoodRecipe;
use App\Models\Meal;
use App\Models\PantryItem;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

test('pantry and recipes endpoints require authentication', function () {
    $this->getJson('/api/pantry')->assertStatus(401);
    $this->postJson('/api/pantry')->assertStatus(401);
    $this->postJson('/api/pantry/consume-recipe')->assertStatus(401);
    $this->postJson('/api/pantry/save-recipe')->assertStatus(401);
    $this->getJson('/api/assistant/pantry-recipes')->assertStatus(401);
});

test('user can perform pantry CRUD with automatic accumulation', function () {
    $user = User::factory()->create();

    // 1. Add item (store 200g of arroz)
    $response = $this->actingAs($user)
        ->postJson('/api/pantry', [
            'name' => 'Arroz',
            'grams' => 200,
        ]);

    $response->assertStatus(201)
        ->assertJsonFragment([
            'name' => 'arroz',
            'grams' => 200,
        ]);

    $this->assertDatabaseHas('pantry_items', [
        'user_id' => $user->id,
        'name' => 'arroz',
        'grams' => 200,
    ]);

    // 2. Accumulate automatically (add 300g of arroz)
    $response = $this->actingAs($user)
        ->postJson('/api/pantry', [
            'name' => 'Arroz',
            'grams' => 300,
        ]);

    $response->assertStatus(200)
        ->assertJsonFragment([
            'name' => 'arroz',
            'grams' => 500, // Accumulated!
        ]);

    $this->assertDatabaseHas('pantry_items', [
        'user_id' => $user->id,
        'name' => 'arroz',
        'grams' => 500,
    ]);

    // 3. List pantry items
    $response = $this->actingAs($user)->getJson('/api/pantry');
    $response->assertStatus(200)
        ->assertJsonCount(1);

    // 4. Update manual stock
    $item = PantryItem::first();
    $response = $this->actingAs($user)
        ->putJson("/api/pantry/{$item->id}", [
            'grams' => 150,
            'quantity' => 1.5,
        ]);

    $response->assertStatus(200)
        ->assertJsonFragment([
            'grams' => 150,
            'quantity' => 1.5,
        ]);

    // 5. Dynamic deletion when stock goes to 0 or null
    $response = $this->actingAs($user)
        ->putJson("/api/pantry/{$item->id}", [
            'grams' => 0,
            'quantity' => 0,
        ]);

    $response->assertStatus(200)
        ->assertJsonFragment([
            'message' => 'Ingrediente eliminado por quedar sin existencias',
            'deleted' => true,
        ]);

    expect(PantryItem::count())->toBe(0);
});

test('pantry recipes generation calls Gemini and returns recipes successfully', function () {
    config(['services.gemini.key' => 'fake-gemini-key']);
    Carbon::setTestNow('2026-05-25 12:00:00');

    $user = User::factory()->create();
    UserProfile::create([
        'user_id' => $user->id,
        'peso_kg' => 80.0,
        'altura_cm' => 180.0,
        'objetivo' => 'musculatura',
        'calorias_objetivo' => 3000,
        'proteina_objetivo_g' => 150,
    ]);

    PantryItem::create([
        'user_id' => $user->id,
        'name' => 'pechuga de pollo',
        'grams' => 500,
    ]);

    $geminiResponse = [
        'recetas' => [
            [
                'nombre' => 'Pollo salteado fit',
                'ingredientes_alacena_usados' => [
                    ['nombre' => 'pechuga de pollo', 'gramos' => 200],
                ],
                'ingredientes_adicionales_necesarios' => ['sal', 'pimienta'],
                'macros_estimados' => [
                    'kcal' => 250,
                    'P' => 45,
                    'C' => 0,
                    'G' => 6,
                ],
                'instrucciones' => [
                    'Paso 1: Cortar pollo.',
                    'Paso 2: Saltear pollo.',
                ],
            ],
        ],
    ];

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => json_encode($geminiResponse)],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($user)->getJson('/api/assistant/pantry-recipes');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'recetas' => [
                '*' => [
                    'nombre',
                    'ingredientes_alacena_usados',
                    'ingredientes_adicionales_necesarios',
                    'macros_estimados' => ['kcal', 'P', 'C', 'G'],
                    'instrucciones',
                ],
            ],
        ])
        ->assertJsonFragment([
            'nombre' => 'Pollo salteado fit',
        ]);

    Carbon::setTestNow();
});

test('pantry recipes falls back to mock recipes when Gemini fails', function () {
    config(['services.gemini.key' => 'fake-gemini-key']);
    Carbon::setTestNow('2026-05-25 12:00:00');

    $user = User::factory()->create();
    UserProfile::create([
        'user_id' => $user->id,
        'peso_kg' => 70.0,
        'altura_cm' => 170.0,
        'objetivo' => 'fat_loss',
        'calorias_objetivo' => 2000,
        'proteina_objetivo_g' => 140,
    ]);

    // Gemini fails
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([], 500),
    ]);

    $response = $this->actingAs($user)->getJson('/api/assistant/pantry-recipes');

    $response->assertStatus(200)
        ->assertJsonStructure(['recetas'])
        ->assertJsonFragment([
            'nombre' => 'Huevo Revuelto Fit Especial (Respaldo Local)',
        ]);

    Carbon::setTestNow();
});

test('user can consume recommended recipe and stock is depleted automatically', function () {
    $user = User::factory()->create();

    // Setup stock
    PantryItem::create([
        'user_id' => $user->id,
        'name' => 'pechuga de pollo',
        'grams' => 500,
    ]);
    PantryItem::create([
        'user_id' => $user->id,
        'name' => 'morrón',
        'quantity' => 1.5,
    ]);

    $payload = [
        'nombre_receta' => 'Pollo salteado',
        'ingredientes_alacena_usados' => [
            ['nombre' => 'pechuga de pollo', 'gramos' => 200],
            ['nombre' => 'morrón', 'cantidad' => 0.5],
        ],
        'macros_estimados' => [
            'kcal' => 250,
            'P' => 45,
            'C' => 2,
            'G' => 6,
        ],
    ];

    $response = $this->actingAs($user)
        ->postJson('/api/pantry/consume-recipe', $payload);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'meal' => ['id', 'user_id', 'description', 'macros', 'eaten_at'],
        ]);

    // Check Meal created in DB
    $this->assertDatabaseHas('meals', [
        'user_id' => $user->id,
        'description' => 'Consumió receta de alacena: Pollo salteado',
    ]);

    // Check virtual stock depletion
    $this->assertDatabaseHas('pantry_items', [
        'user_id' => $user->id,
        'name' => 'pechuga de pollo',
        'grams' => 300, // 500 - 200
    ]);
    $this->assertDatabaseHas('pantry_items', [
        'user_id' => $user->id,
        'name' => 'morrón',
        'quantity' => 1.0, // 1.5 - 0.5
    ]);
});

test('user can save recipe as a private compound recipe', function () {
    $user = User::factory()->create();

    $payload = [
        'nombre_receta' => 'Pollo al verdeo',
        'ingredientes_alacena_usados' => [
            [
                'nombre' => 'pechuga de pollo',
                'gramos' => 200,
                'macros_estimados' => ['P' => 40, 'C' => 0, 'G' => 5, 'kcal' => 220],
            ],
        ],
    ];

    $response = $this->actingAs($user)
        ->postJson('/api/pantry/save-recipe', $payload);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'recipe' => ['id', 'user_id', 'name', 'items'],
        ]);

    // Check FoodRecipe created in DB
    $this->assertDatabaseHas('food_recipes', [
        'user_id' => $user->id,
        'name' => 'pollo al verdeo',
    ]);

    // Check resolved food and items
    $recipe = FoodRecipe::first();
    expect(Food::count())->toBe(1)
        ->and($recipe->items()->count())->toBe(1);

    $resolvedFood = Food::first();
    expect($resolvedFood->name)->toBe('pechuga de pollo')
        // Protein scaled to 100g standard base (40g protein per 200g chicken = 20g protein per 100g)
        ->and($resolvedFood->protein)->toBe(20.0);
});
