<?php

use App\Models\DailyLog;
use App\Models\Meal;
use App\Models\SleepLog;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Workout;
use App\Services\WeeklyAuditService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

test('weekly audit endpoint requires authentication', function () {
    $this->getJson('/api/assistant/weekly-audit')->assertStatus(401);
});

test('weekly audit compiles weekly data correctly and calls Gemini successfully', function () {
    config(['services.gemini.key' => 'fake-gemini-key']);
    Carbon::setTestNow('2026-05-25 10:00:00'); // Monday

    $user = User::factory()->create();
    UserProfile::create([
        'user_id' => $user->id,
        'peso_kg' => 80.0,
        'altura_cm' => 180.0,
        'objetivo' => 'musculatura',
        'calorias_objetivo' => 3000,
        'proteina_objetivo_g' => 180,
    ]);

    // Create 7 days of logs (Monday 25 to preceding days)
    for ($i = 6; $i >= 0; $i--) {
        $date = Carbon::parse('2026-05-25')->subDays($i)->toDateString();

        $log = new DailyLog;
        $log->user_id = $user->id;
        $log->date = $date;
        $log->water_ml = 2000;
        $log->supplements = ['creatina'];
        $log->save();

        Meal::create([
            'user_id' => $user->id,
            'description' => 'Comida de test',
            'macros' => ['P' => 30, 'C' => 50, 'G' => 10, 'kcal' => 410],
            'hunger_level' => 'media',
            'eaten_at' => $date . ' 12:00:00',
        ]);

        Workout::create([
            'user_id' => $user->id,
            'date' => $date,
            'start_time' => '18:00:00',
            'period' => 'tarde',
            'muscular_groups' => ['pierna'],
            'intensity' => 'alta',
            'duration_minutes' => 60,
        ]);

        SleepLog::create([
            'user_id' => $user->id,
            'date' => $date,
            'went_to_sleep_at' => $date . ' 23:00:00',
            'woke_up_at' => Carbon::parse($date)->addDay()->format('Y-m-d') . ' 07:00:00',
            'duration_minutes' => 480,
            'quality' => 'buena',
        ]);
    }

    $geminiResponse = [
        'puntaje_consistencia' => 95,
        'diagnostico_conductual' => 'Tu consistencia en el entrenamiento de pierna y metas calóricas ha sido espectacular esta semana.',
        'punto_critico_falla' => 'Consumo hídrico algo bajo considerando los entrenamientos de pierna diarios de alta intensidad.',
        'plan_de_accion' => [
            'Elevar el consumo de agua a 3 litros diarios.',
            'Consumir un snack pre-entreno con más carbohidratos.',
        ],
        'recomendacion_metabolica' => 'Mantener tus 3000 kcal ya que la consistencia es excelente para tu meta de musculatura.',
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

    $response = $this->actingAs($user)->getJson('/api/assistant/weekly-audit');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'puntaje_consistencia',
            'diagnostico_conductual',
            'punto_critico_falla',
            'plan_de_accion',
            'recomendacion_metabolica',
        ])
        ->assertJsonFragment([
            'puntaje_consistencia' => 95,
            'punto_critico_falla' => 'Consumo hídrico algo bajo considerando los entrenamientos de pierna diarios de alta intensidad.',
        ]);

    Carbon::setTestNow();
});

test('weekly audit falls back to local mock when Gemini fails or is empty', function () {
    config(['services.gemini.key' => 'fake-gemini-key']);
    Carbon::setTestNow('2026-05-25 10:00:00');

    $user = User::factory()->create();
    UserProfile::create([
        'user_id' => $user->id,
        'peso_kg' => 70.0,
        'altura_cm' => 170.0,
        'objetivo' => 'fat_loss',
        'calorias_objetivo' => 2000,
        'proteina_objetivo_g' => 140,
    ]);

    // Force failure
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([], 500),
    ]);

    $response = $this->actingAs($user)->getJson('/api/assistant/weekly-audit');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'puntaje_consistencia',
            'diagnostico_conductual',
            'punto_critico_falla',
            'plan_de_accion',
            'recomendacion_metabolica',
        ])
        ->assertJsonFragment([
            'puntaje_consistencia' => 75,
            'recomendacion_metabolica' => 'Mantener las calorías recomendadas de tu meta de fat_loss y priorizar la adherencia antes de realizar un ajuste metabólico.',
        ]);

    Carbon::setTestNow();
});
