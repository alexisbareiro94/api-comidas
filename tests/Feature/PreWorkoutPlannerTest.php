<?php

use App\Models\Food;
use App\Models\FoodRecipe;
use App\Models\FoodRecipeItem;
use App\Models\User;
use App\Models\UserAllergy;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    // Clear Gemini key config by default to guarantee deterministic mock fallback tests
    config(['services.gemini.key' => '']);
});

test('pre-workout endpoint requires authentication', function () {
    $this->getJson('/api/assistant/pre-workout')
        ->assertStatus(401);
});

test('returns standard rest-day plan when no training is scheduled within 24 hours', function () {
    Carbon::setTestNow('2026-05-22 15:00:00'); // Friday

    $user = User::factory()->create([
        'training_days' => ['lunes', 'miércoles'], // No training today (Friday) or tomorrow (Saturday)
        'preferred_training_time' => '19:00',
    ]);

    $response = $this->actingAs($user)
        ->get('/api/assistant/pre-workout');

    $response->assertSuccessful();

    expect($response->headers->get('Content-Type'))->toContain('text/plain')
        ->and($response->getContent())->toContain('ENTRENAMIENTO: Sin entrenamientos específicos programados')
        ->and($response->getContent())->toContain('ESTRATEGIA: Nutrición base para días de descanso activo')
        ->and($response->getContent())->toContain('OPCION_COMIDA: Tortilla de 3 claras');

    Carbon::setTestNow(); // Reset
});

test('returns pre-workout snack plan for training scheduled later today', function () {
    Carbon::setTestNow('2026-05-22 15:00:00'); // Friday

    $user = User::factory()->create([
        'training_days' => ['viernes', 'domingo'], // Training today (Friday)
        'preferred_training_time' => '19:00', // In 4 hours
    ]);

    $response = $this->actingAs($user)
        ->get('/api/assistant/pre-workout');

    $response->assertSuccessful();

    expect($response->headers->get('Content-Type'))->toContain('text/plain')
        ->and($response->getContent())->toContain('ENTRENAMIENTO: Programado para hoy a las 19:00 (viernes).')
        ->and($response->getContent())->toContain('ESTRATEGIA: Snack pre-entreno para hoy a las 19:00')
        ->and($response->getContent())->toContain('OPCION_COMIDA: Avena con plátano y miel')
        ->and($response->getContent())->toContain('TIMING: Consumir entre 90 y 120 minutos antes de entrenar');

    Carbon::setTestNow(); // Reset
});

test('returns carb-loading dinner plan for training scheduled tomorrow', function () {
    Carbon::setTestNow('2026-05-22 15:00:00'); // Friday

    $user = User::factory()->create([
        'training_days' => ['sábado'], // Tomorrow (Saturday)
        'preferred_training_time' => '08:00',
    ]);

    $response = $this->actingAs($user)
        ->get('/api/assistant/pre-workout');

    $response->assertSuccessful();

    expect($response->headers->get('Content-Type'))->toContain('text/plain')
        ->and($response->getContent())->toContain('ENTRENAMIENTO: Programado para mañana a las 08:00 (sábado).')
        ->and($response->getContent())->toContain('ESTRATEGIA: Carga de carbohidratos en la cena de hoy para preparar el entreno de mañana')
        ->and($response->getContent())->toContain('OPCION_COMIDA: Pasta de sémola o arroz jazmín')
        ->and($response->getContent())->toContain('TIMING: Consumir en la cena de hoy para rellenar completamente los depósitos');

    Carbon::setTestNow(); // Reset
});

test('substitutes avena if user is allergic to it in mock fallback', function () {
    Carbon::setTestNow('2026-05-22 15:00:00'); // Friday

    $user = User::factory()->create([
        'training_days' => ['viernes'],
        'preferred_training_time' => '17:00',
    ]);

    // Register allergy to avena
    UserAllergy::create([
        'user_id' => $user->id,
        'name' => 'Avena ecológica',
    ]);

    $response = $this->actingAs($user)
        ->get('/api/assistant/pre-workout');

    $response->assertSuccessful();

    // Verify it doesn't suggest Avena, but switches to white rice suggestion instead
    expect($response->getContent())->not->toContain('Avena con plátano')
        ->and($response->getContent())->toContain('OPCION_COMIDA: Arroz blanco hervido con pechuga de pollo');

    Carbon::setTestNow(); // Reset
});

test('prioritizes user custom recipes in mock fallback', function () {
    Carbon::setTestNow('2026-05-22 15:00:00'); // Friday

    $user = User::factory()->create([
        'training_days' => ['viernes'],
        'preferred_training_time' => '17:00',
    ]);

    $food = Food::create([
        'name' => 'Pan de trigo sarraceno',
        'calories' => 240,
        'protein' => 6.0,
        'carbs' => 45.0,
        'fats' => 2.0,
        'default_grams' => 100,
    ]);

    // Create user recipe
    $recipe = FoodRecipe::create([
        'user_id' => $user->id,
        'name' => 'Tostadas de Sarraceno Deportivas',
    ]);
    FoodRecipeItem::create([
        'recipe_id' => $recipe->id,
        'food_id' => $food->id,
        'grams' => 80,
    ]);

    $response = $this->actingAs($user)
        ->get('/api/assistant/pre-workout');

    $response->assertSuccessful();

    // Verify that the custom recipe name is featured in the output food option
    expect($response->getContent())->toContain("OPCION_COMIDA: Tu receta de 'Tostadas de Sarraceno Deportivas' adaptada (macros pre-entreno óptimos)");

    Carbon::setTestNow(); // Reset
});

test('successfully calls Gemini API and returns generated plain text recommendation when key is present', function () {
    Carbon::setTestNow('2026-05-22 15:00:00'); // Friday
    config(['services.gemini.key' => 'fake-preworkout-gemini-key']);

    $user = User::factory()->create([
        'training_days' => ['viernes'],
        'preferred_training_time' => '18:00',
        'daily_calorie_target' => 2800,
        'protein_target' => 170,
        'carbs_target' => 320,
    ]);

    UserAllergy::create([
        'user_id' => $user->id,
        'name' => 'Maní',
    ]);

    $expectedResponse = "ENTRENAMIENTO: Programado para hoy a las 18:00 (viernes) - 3h restante.\n".
                        "ESTRATEGIA: Carga rápida de glucógeno para rendimiento glucolítico óptimo.\n".
                        "OPCION_COMIDA: Tostadas con plátano y miel (P:6g C:50g G:2g 240kcal)\n".
                        "TIMING: Consumir a las 16:00 (2h antes)\n".
                        'HIDRATACION_SUPLEMENTOS: 500ml agua + 5g creatina. Evitar trazas de maní.';

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $expectedResponse],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($user)
        ->get('/api/assistant/pre-workout');

    $response->assertSuccessful();
    expect($response->headers->get('Content-Type'))->toContain('text/plain')
        ->and($response->getContent())->toBe($expectedResponse);

    Http::assertSent(function ($request) {
        $body = json_decode($request->body(), true);
        $promptText = $body['contents'][0]['parts'][0]['text'] ?? '';

        return str_contains($request->url(), 'generativelanguage.googleapis.com')
            && str_contains($promptText, 'asesor clínico y motivacional en nutrición deportiva')
            && str_contains($promptText, 'Alergias registradas: Maní')
            && str_contains($promptText, 'Meta de Carbohidratos: 320g');
    });

    Carbon::setTestNow(); // Reset
});

test('returns day-specific training hour suggestions for pre-workout planner', function () {
    Carbon::setTestNow('2026-05-22 15:00:00'); // Friday

    $user = User::factory()->create([
        'training_days' => [
            'lunes' => '20:00',
            'martes' => '20:00',
            'viernes' => '17:00', // Today (Friday) in 2 hours
        ],
        'preferred_training_time' => '19:00', // Global time
    ]);

    $response = $this->actingAs($user)
        ->get('/api/assistant/pre-workout');

    $response->assertSuccessful();

    // Verify it uses the day-specific hour (17:00) instead of the global hour (19:00)
    expect($response->getContent())->toContain('ENTRENAMIENTO: Programado para hoy a las 17:00 (viernes).')
        ->and($response->getContent())->toContain('ESTRATEGIA: Snack pre-entreno para hoy a las 17:00');

    Carbon::setTestNow(); // Reset
});
