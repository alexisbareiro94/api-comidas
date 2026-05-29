<?php

use App\Models\DailyLog;
use App\Models\FoodMap;
use App\Models\Meal;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Workout;
use App\Services\NutritionalAssistantService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

test('it compiles context correctly for the user', function () {
    Carbon::setTestNow('2026-05-22 15:40:00'); // Friday

    $user = User::factory()->create([
        'regular_supplements' => ['creatina monohidrato', 'proteína whey'],
    ]);

    // Create Profile
    UserProfile::create([
        'user_id' => $user->id,
        'peso_kg' => 75.5,
        'altura_cm' => 178.0,
        'objetivo' => 'musculatura',
        'calorias_objetivo' => 2500,
        'proteina_objetivo_g' => 160,
    ]);

    // Create 3 Days History (excl. today 2026-05-22)
    // 2026-05-21 (Thursday) -> workout morning
    Workout::create([
        'user_id' => $user->id,
        'date' => '2026-05-21',
        'start_time' => '08:30:00',
        'period' => 'mañana',
        'muscular_groups' => ['pecho', 'triceps'],
        'intensity' => 'alta',
        'duration_minutes' => 60,
    ]);

    Meal::create([
        'user_id' => $user->id,
        'description' => 'Desayuno pre-entreno',
        'macros' => ['P' => 20, 'C' => 45, 'G' => 10, 'kcal' => 350],
        'hunger_level' => 'media',
        'eaten_at' => '2026-05-21 07:30:00',
    ]);

    $log = DailyLog::where('user_id', $user->id)->whereDate('date', '2026-05-21')->first();
    if (! $log) {
        $log = new DailyLog;
        $log->user_id = $user->id;
        $log->date = '2026-05-21';
    }
    $log->water_ml = 2500;
    $log->supplements = ['creatina'];
    $log->last_drink_at = '2026-05-21 21:00:00';
    $log->save();

    // Instantiate service and compile context
    $service = new NutritionalAssistantService;
    $context = $service->compileContext($user, '¿Qué debería comer ahora?', 'alta');

    expect($context)->toBeArray()
        ->toHaveKeys(['historial_3d', 'perfil', 'estado', 'pregunta_usuario'])
        ->and($context['pregunta_usuario'])->toBe('¿Qué debería comer ahora?')
        ->and($context['perfil']['peso_kg'])->toBe(75.5)
        ->and($context['perfil']['objetivo'])->toBe('musculatura')
        ->and($context['perfil']['regular_supplements'])->toEqual(['creatina monohidrato', 'proteína whey'])
        ->and($context['estado']['dia_semana'])->toBe('viernes')
        ->and($context['estado']['hambre'])->toBe('alta')
        ->and($context['historial_3d'])->toHaveCount(3);

    // Assert Thursday workout summary details inside 3-day history
    $thursdayHistory = collect($context['historial_3d'])->firstWhere('date', '2026-05-21');
    expect($thursdayHistory)->not->toBeNull()
        ->and($thursdayHistory['type'])->toBe('entreno')
        ->and($thursdayHistory['summary'])->toContain('Consumo: 350 kcal')
        ->and($thursdayHistory['summary'])->toContain('Agua: 2500ml')
        ->and($thursdayHistory['summary'])->toContain('Entreno: pecho, triceps');

    Carbon::setTestNow(); // Reset
});

test('it includes regular supplements in context builder buildContext', function () {
    $user = User::factory()->create([
        'regular_supplements' => ['creatina', 'glutamina'],
    ]);

    $builder = app(\App\Services\NutritionContextBuilder::class);
    $context = $builder->buildContext($user, 'media');

    expect($context['user_profile']['regular_supplements'])->toEqual(['creatina', 'glutamina']);
});

test('it successfully calls Gemini API and returns plain text recommendation', function () {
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

    FoodMap::create([
        'name' => 'Pollo',
        'protein' => 31,
        'carbs' => 0,
        'fat' => 4,
        'calories' => 165,
    ]);

    $expectedText = "DECISION: SÍ - Necesitas proteína limpia\n".
                    "HIDRATACION/SUPLEMENTOS: Agua 300ml, whey\n".
                    "OPCION_COMIDA: Pollo - P:31 C:0 G:4 kcal:165 - Aporte alto de proteína\n".
                    "TIMING: Comer de inmediato post-entrenamiento\n".
                    'AJUSTE_DIARIO: Quedan 80g de proteína para meta.';

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $expectedText],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $service = new NutritionalAssistantService;
    $recommendation = $service->getRecommendation($user, '¿Qué ceno hoy?');

    expect($recommendation)->toBe($expectedText);

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'generativelanguage.googleapis.com')
            && str_contains($request->body(), 'ceno hoy')
            && str_contains($request->body(), 'Pollo');
    });
});

test('api endpoint returns plain text response', function () {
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

    $expectedText = "DECISION: SÍ - Tomar agua ahora\n".
                    "HIDRATACION/SUPLEMENTOS: Agua 400ml\n".
                    "OPCION_COMIDA: N/A\n".
                    "TIMING: De inmediato\n".
                    'AJUSTE_DIARIO: Hidratación correcta.';

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $expectedText],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($user)
        ->postJson('/api/assistant/recommend', [
            'pregunta_usuario' => '¿Tomo agua ya?',
            'hambre' => 'baja',
        ]);

    $response->assertSuccessful();
    expect($response->headers->get('Content-Type'))->toContain('text/plain')
        ->and($response->getContent())->toBe($expectedText);
});

test('it falls back to high quality simulated mock recommendation when Gemini fails or returns 429', function () {
    // Set API Key to prove it goes to the HTTP block
    config(['services.gemini.key' => 'fake-gemini-key']);

    $user = User::factory()->create([
        'protein_target' => 150,
    ]);

    // Force Gemini call to fail (e.g. 429 Rate Limit)
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'error' => [
                'code' => 429,
                'message' => 'Quota Exceeded',
            ],
        ], 429),
    ]);

    $response = $this->actingAs($user)
        ->postJson('/api/assistant/recommend', [
            'pregunta_usuario' => '¿Qué almuerzo?',
            'hambre' => 'alta',
        ]);

    $response->assertSuccessful();
    expect($response->headers->get('Content-Type'))->toContain('text/plain')
        ->and($response->getContent())->toContain('DECISION: SÍ - Nutrición balanceada recomendada (Respaldo Local: Error o falta de configuración en el proveedor [gemini])')
        ->and($response->getContent())->toContain('OPCION_COMIDA: Pasta con carne molida magra')
        ->and($response->getContent())->toContain('AJUSTE_DIARIO: Restan aprox 150g de proteína');
});
