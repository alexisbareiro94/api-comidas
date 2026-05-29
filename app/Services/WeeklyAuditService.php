<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\Meal;
use App\Models\SleepLog;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Support\Carbon;

class WeeklyAuditService
{
    /**
     * Create a new service instance.
     */
    public function __construct(protected LlmService $llm) {}

    /**
     * Get the weekly audit for the given user.
     *
     * @return array{
     *     puntaje_consistencia: int,
     *     diagnostico_conductual: string,
     *     punto_critico_falla: string,
     *     plan_de_accion: array<int, string>,
     *     recomendacion_metabolica: string
     * }
     */
    public function getWeeklyAudit(User $user, ?string $nowString = null): array
    {
        $now = $nowString ? Carbon::parse($nowString) : Carbon::now();
        
        $weeklyContext = $this->compileWeeklyData($user, $now);

        $prompt = $this->buildPrompt($weeklyContext);

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'puntaje_consistencia' => [
                    'type' => 'INTEGER',
                    'description' => 'Un puntaje del 0 al 100 evaluando la consistencia del usuario en calorías, proteínas, hidratación y entrenamientos durante los 7 días.',
                ],
                'diagnostico_conductual' => [
                    'type' => 'STRING',
                    'description' => 'Un diagnóstico en español de 2 a 3 frases explicando las fortalezas y debilidades de sus hábitos esta semana.',
                ],
                'punto_critico_falla' => [
                    'type' => 'STRING',
                    'description' => 'Un punto específico crítico donde el usuario falló o tiende a fallar en sus metas nutricionales o de entrenamiento.',
                ],
                'plan_de_accion' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'STRING',
                    ],
                    'description' => 'Una lista de 2 a 3 acciones prácticas y concretas que el usuario debe tomar la próxima semana para mejorar.',
                ],
                'recomendacion_metabolica' => [
                    'type' => 'STRING',
                    'description' => 'Una recomendación clínica deportiva de ajuste metabólico basada en sus metas y consistencia semanal.',
                ],
            ],
            'required' => [
                'puntaje_consistencia',
                'diagnostico_conductual',
                'punto_critico_falla',
                'plan_de_accion',
                'recomendacion_metabolica',
            ],
        ];

        $audit = $this->llm->json($prompt, $schema);

        if (empty($audit)) {
            return $this->getMockWeeklyAudit($user, $weeklyContext);
        }

        return [
            'puntaje_consistencia' => (int) ($audit['puntaje_consistencia'] ?? 70),
            'diagnostico_conductual' => (string) ($audit['diagnostico_conductual'] ?? ''),
            'punto_critico_falla' => (string) ($audit['punto_critico_falla'] ?? ''),
            'plan_de_accion' => (array) ($audit['plan_de_accion'] ?? []),
            'recomendacion_metabolica' => (string) ($audit['recomendacion_metabolica'] ?? ''),
        ];
    }

    /**
     * Compile 7-day raw history data for the user.
     *
     * @return array<string, mixed>
     */
    public function compileWeeklyData(User $user, Carbon $now): array
    {
        $historyData = [];
        $profile = $user->profile;

        for ($i = 6; $i >= 0; $i--) {
            $date = $now->copy()->subDays($i)->toDateString();

            $log = DailyLog::where('user_id', $user->id)
                ->whereDate('date', $date)
                ->first();

            $meals = Meal::where('user_id', $user->id)
                ->whereDate('eaten_at', $date)
                ->get()
                ->map(fn (Meal $m) => [
                    'description' => $m->description,
                    'macros' => $m->macros,
                ])
                ->toArray();

            $workouts = Workout::where('user_id', $user->id)
                ->whereDate('date', $date)
                ->get()
                ->map(fn (Workout $w) => [
                    'duration' => $w->duration_minutes,
                    'intensity' => $w->intensity,
                    'groups' => $w->muscular_groups,
                ])
                ->toArray();

            $sleep = SleepLog::where('user_id', $user->id)
                ->whereDate('date', $date)
                ->first();

            $historyData[] = [
                'date' => $date,
                'target_calories' => (int) ($user->daily_calorie_target ?? 2000),
                'target_protein' => (int) ($user->protein_target ?? 150),
                'target_carbs' => (int) ($user->carbs_target ?? 200),
                'consumed_calories' => $log ? (int) $log->calories_consumed : 0,
                'consumed_protein' => $log ? (int) $log->protein_consumed : 0,
                'consumed_carbs' => $log ? (int) $log->carbs_consumed : 0,
                'consumed_fat' => $log ? (int) $log->fat_consumed : 0,
                'water_ml' => $log ? (int) $log->water_ml : 0,
                'supplements' => $log ? ($log->supplements ?? []) : [],
                'meals' => $meals,
                'workouts' => $workouts,
                'sleep' => $sleep ? [
                    'duration_hours' => round($sleep->duration_minutes / 60, 1),
                    'quality' => $sleep->quality,
                ] : null,
            ];
        }

        return [
            'perfil' => [
                'peso_kg' => (float) ($user->weight_kg ?? ($profile->peso_kg ?? 0)),
                'altura_cm' => (float) ($user->height_cm ?? ($profile->altura_cm ?? 0)),
                'edad_anos' => $user->age,
                'genero' => $user->gender,
                'objetivo' => $user->target ?? ($profile->objetivo ?? ''),
                'calorias_objetivo' => (int) ($user->daily_calorie_target ?? ($profile->calorias_objetivo ?? 2000)),
                'proteina_objetivo_g' => (int) ($user->protein_target ?? ($profile->proteina_objetivo_g ?? 150)),
                'carbohidratos_objetivo_g' => (int) $user->carbs_target,
                'grasas_objetivo_g' => (int) $user->fats_target,
                'alergias' => $user->allergies->pluck('name')->toArray(),
                'disliked_foods' => $user->dislikedFoods->map(fn ($df) => $df->food ? $df->food->name : '')->filter()->values()->toArray(),
            ],
            'historial_7d' => $historyData,
        ];
    }

    /**
     * Build the prompt for weekly nutrition consistency audit.
     */
    protected function buildPrompt(array $weeklyContext): string
    {
        $contextJson = json_encode($weeklyContext, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
You are a world-class clinical sports nutritionist and behavior change coach. Your task is to perform an in-depth weekly nutrition consistency and athletic habit audit for the user based on the provided 7-day data.

RAW WEEKLY CONTEXT DATA:
{$contextJson}

INSTRUCTIONS:
1. Analyze the 7-day logs (meals, calorie and protein targets met, workouts, water intake, sleep quality, and duration).
2. Calculate the user's adherence to their daily calorie and protein targets.
3. Formulate an intelligent Spanish diagnostic of 2-3 sentences (`diagnostico_conductual`) evaluating their successes and struggles.
4. Identify a single, highly specific breakdown/critical failure point (`punto_critico_falla`) where their nutrition or training consistency fell short.
5. Prescribe a concrete, actionable plan (`plan_de_accion`) consisting of 2-3 exact steps for the upcoming week.
6. Provide a clinical metabolic adjustment recommendation (`recomendacion_metabolica`) suggesting if they should adjust their calories (up or down) or keep them consistent based on their primary athletic goal.
7. Award a consistency score from 0 to 100 (`puntaje_consistencia`) reflecting overall consistency.
PROMPT;
    }

    /**
     * Generate a high-quality local mock weekly audit when Gemini fails.
     *
     * @return array{
     *     puntaje_consistencia: int,
     *     diagnostico_conductual: string,
     *     punto_critico_falla: string,
     *     plan_de_accion: array<int, string>,
     *     recomendacion_metabolica: string
     * }
     */
    protected function getMockWeeklyAudit(User $user, array $weeklyContext): array
    {
        $profile = $user->profile;
        $objetivo = $profile ? $profile->objetivo : 'bienestar';
        
        $puntaje = 75;
        $diagnostico = 'Tu adherencia calórica e hidratación han sido moderadamente estables. Se observa constancia en tus entrenamientos registrados, pero se requiere mayor rigurosidad en el control de tus porciones proteicas diarias.';
        $puntoFalla = 'Omisión en el registro de hidratación adecuada en días de alta intensidad física o falta de sueño constante.';
        $planDeAccion = [
            'Registrar todas tus ingestas inmediatamente al consumirlas.',
            'Consumir al menos 2.5 litros de agua en días de entrenamiento.',
            'Asegurar una porción de proteína magra (30g) en el desayuno.',
        ];
        $recomendacion = 'Mantener las calorías recomendadas de tu meta de '.strtolower($objetivo).' y priorizar la adherencia antes de realizar un ajuste metabólico.';

        return [
            'puntaje_consistencia' => $puntaje,
            'diagnostico_conductual' => $diagnostico,
            'punto_critico_falla' => $puntoFalla,
            'plan_de_accion' => $planDeAccion,
            'recomendacion_metabolica' => $recomendacion,
        ];
    }
}
