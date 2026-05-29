<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\FoodMap;
use App\Models\FoodRecipe;
use App\Models\Meal;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class NutritionalAssistantService
{
    /**
     * The context builder instance.
     */
    protected NutritionContextBuilder $contextBuilder;

    /**
     * The LLM service instance.
     */
    protected LlmService $llm;

    /**
     * Create a new class instance.
     */
    public function __construct(
        ?NutritionContextBuilder $contextBuilder = null,
        ?LlmService $llm = null
    ) {
        $this->contextBuilder = $contextBuilder ?? app(NutritionContextBuilder::class);
        $this->llm = $llm ?? app(LlmService::class);
    }

    /**
     * Get nutritional and performance recommendation for the user.
     */
    public function getRecommendation(User $user, string $question, string $hungerLevel = 'media'): string
    {
        $context = $this->contextBuilder->buildContext($user, $hungerLevel);
        $context['pregunta_usuario'] = $question;

        $foodMapData = $this->compileFoodMap();

        $systemPrompt = $this->buildSystemPrompt($context, $foodMapData);

        $text = $this->llm->text($systemPrompt);

        if (empty($text)) {
            $provider = config('services.llm.provider', 'gemini');

            return $this->getMockRecommendation($user, $context, "Error o falta de configuración en el proveedor [{$provider}]");
        }

        return $text;
    }

    /**
     * Get the compiled debug context and prompt payload that gets sent to the LLM.
     *
     * @return array<string, mixed>
     */
    public function getRecommendationDebug(User $user, string $question, string $hungerLevel = 'media'): array
    {
        $context = $this->contextBuilder->buildContext($user, $hungerLevel);
        $context['pregunta_usuario'] = $question;

        $foodMapData = $this->compileFoodMap();

        $systemPrompt = $this->buildSystemPrompt($context, $foodMapData);

        $provider = config('services.llm.provider', 'gemini');
        $model = config("services.llm.{$provider}.model") ?? (($provider === 'gemini') ? 'gemini-2.5-flash' : 'deepseek-chat');

        return [
            'llm_provider' => $provider,
            'llm_model' => $model,
            'user_question' => $question,
            'hunger_level' => $hungerLevel,
            'compiled_context' => $context,
            'food_map_reference' => $foodMapData,
            'final_system_prompt' => $systemPrompt,
        ];
    }

    /**
     * Compile the structured context JSON for the user.
     *
     * @return array<string, mixed>
     */
    public function compileContext(User $user, string $question, string $hungerLevel): array
    {
        $now = Carbon::now();
        $today = $now->toDateString();

        // 1. Compile 3-Day History (excluding today)
        $historial = [];
        for ($i = 3; $i >= 1; $i--) {
            $date = $now->copy()->subDays($i)->toDateString();

            // Get workout for that day
            $workout = Workout::where('user_id', $user->id)
                ->whereDate('date', $date)
                ->first();

            // Get meals for that day
            $meals = Meal::where('user_id', $user->id)
                ->whereDate('eaten_at', $date)
                ->get();

            // Get daily log (water, supplements)
            $dailyLog = DailyLog::where('user_id', $user->id)
                ->whereDate('date', $date)
                ->first();

            $totalCalories = 0;
            $totalP = 0;
            $totalC = 0;
            $totalG = 0;

            foreach ($meals as $meal) {
                $macros = $meal->macros;
                $totalP += $macros['P'] ?? 0;
                $totalC += $macros['C'] ?? 0;
                $totalG += $macros['G'] ?? 0;
                $totalCalories += $macros['kcal'] ?? 0;
            }

            $type = $workout ? 'entreno' : 'descanso';

            $summaryParts = [];
            $summaryParts[] = "Consumo: {$totalCalories} kcal (P: {$totalP}g, C: {$totalC}g, G: {$totalG}g)";

            if ($dailyLog) {
                $water = $dailyLog->water_ml;
                $supps = implode(', ', $dailyLog->supplements ?? []);
                $summaryParts[] = "Agua: {$water}ml";
                if (! empty($supps)) {
                    $summaryParts[] = "Suplementos: {$supps}";
                }
            } else {
                $summaryParts[] = 'Agua: 0ml';
            }

            if ($workout) {
                $groups = implode(', ', $workout->muscular_groups ?? []);
                $summaryParts[] = "Entreno: {$groups} ({$workout->intensity}, {$workout->duration_minutes} min)";
            } else {
                $summaryParts[] = 'Sin entrenamiento registrado';
            }

            $historial[] = [
                'date' => $date,
                'type' => $type,
                'summary' => implode('. ', $summaryParts),
            ];
        }

        // 2. Profile data
        $profile = $user->profile;
        $perfilData = $profile ? [
            'peso_kg' => (float) $profile->peso_kg,
            'altura_cm' => (float) $profile->altura_cm,
            'objetivo' => $profile->objetivo,
            'calorias_objetivo' => (int) $profile->calorias_objetivo,
            'proteina_objetivo_g' => (int) $profile->proteina_objetivo_g,
            'regular_supplements' => $user->regular_supplements ?? [],
        ] : [
            'peso_kg' => 70.0,
            'altura_cm' => 170.0,
            'objetivo' => 'mantenimiento',
            'calorias_objetivo' => 2000,
            'proteina_objetivo_g' => 140,
            'regular_supplements' => $user->regular_supplements ?? [],
        ];

        // 3. Current day state
        $todayLog = DailyLog::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $lastMeal = Meal::where('user_id', $user->id)
            ->whereDate('eaten_at', $today)
            ->latest('eaten_at')
            ->first();

        $todayWorkout = Workout::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        // Map day name to Spanish
        $daysInSpanish = [
            'Monday' => 'lunes',
            'Tuesday' => 'martes',
            'Wednesday' => 'miércoles',
            'Thursday' => 'jueves',
            'Friday' => 'viernes',
            'Saturday' => 'sábado',
            'Sunday' => 'domingo',
        ];
        $diaSemana = $daysInSpanish[$now->format('l')] ?? strtolower($now->translatedFormat('l'));

        $estadoData = [
            'dia_semana' => $diaSemana,
            'hora_actual' => $now->format('H:i'),
            'hambre' => $hungerLevel,
            'ultima_comida' => $lastMeal ? [
                'time' => $lastMeal->eaten_at->format('H:i'),
                'descripcion' => $lastMeal->description,
                'macros' => [
                    'P' => (int) ($lastMeal->macros['P'] ?? 0),
                    'C' => (int) ($lastMeal->macros['C'] ?? 0),
                    'G' => (int) ($lastMeal->macros['G'] ?? 0),
                    'kcal' => (int) ($lastMeal->macros['kcal'] ?? 0),
                ],
            ] : null,
            'entreno_hoy' => $todayWorkout ? [
                'time' => $todayWorkout->start_time ? Carbon::parse($todayWorkout->start_time)->format('H:i') : '19:00',
                'periodo' => $todayWorkout->period,
                'grupos' => $todayWorkout->muscular_groups,
                'intensity' => $todayWorkout->intensity,
                'duracion_min' => (int) $todayWorkout->duration_minutes,
            ] : null,
            'suplementos_tomados_hoy' => $todayLog ? ($todayLog->supplements ?? []) : [],
            'agua_ml_dia' => $todayLog ? (int) $todayLog->water_ml : 0,
        ];

        return [
            'historial_3d' => $historial,
            'perfil' => $perfilData,
            'estado' => $estadoData,
            'pregunta_usuario' => $question,
        ];
    }

    /**
     * Retrieve all food macro mappings from database.
     *
     * @return array<int, array<string, mixed>>
     */
    public function compileFoodMap(): array
    {
        return FoodMap::all()->map(function (FoodMap $food) {
            return [
                'name' => $food->name,
                'P' => (int) $food->protein,
                'C' => (int) $food->carbs,
                'G' => (int) $food->fat,
                'kcal' => (int) $food->calories,
            ];
        })->toArray();
    }

    /**
     * Build the fully hydrated system prompt with injected context.
     *
     * @param  array<string, mixed>  $context
     * @param  array<int, array<string, mixed>>  $foodMapData
     */
    public function buildSystemPrompt(array $context, array $foodMapData): string
    {
        $contextJson = json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $foodMapJson = json_encode($foodMapData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
ERES un asistente nutricional y de rendimiento personal. Tu única función es analizar los datos estructurados que recibes y devolver EXCLUSIVAMENTE TEXTO PLANO con una recomendación accionable. No uses markdown, no uses negritas, no saludes, no expliques tu razonamiento.

[REGLAS INQUEBRANTABLES]
1. CONTEXTOS SOLO DB: Usa exclusivamente los datos inyectados en [CONTEXTO_COMPLETO] y [MAPEO_ALIMENTOS]. Nunca inventes macros, porciones o alimentos.
2. CÁLCULO ENTERO: Si debes ajustar macros, redondea a números enteros conservadores. Ej: 3 huevos ≈ 20g proteína, 100g pan ≈ 6g proteína, 30g queso ≈ 7g proteína.
3. VENTANA 3 DÍAS: Revisa tendencias acumuladas en `history` (déficit/superávit, consistencia horaria, hidratación, suplementos). Si el usuario lleva 2 días bajo proteína, prioriza corrección hoy.
4. HORARIO SEMANAL DE ENTRENAMIENTO:
   - Miércoles/Jueves: Entreno MAÑANA. Pre-entreno (1-2h antes): carbos ligeros. Post-entreno (<2h): proteína + carbos rápidos.
   - Lunes/Martes/Viernes: Entreno NOCHE. Distribuye carbos hacia la tarde. Evita densidad calórica <2h pre-entreno. Post-entreno: proteína moderada + carbos ligeros si la cena está cerca.
   - Sábado/Domingo: Descanso activo o recuperación. Mantén proteína alta, reduce carbos, prioriza fibra y grasas.
5. HIDRATACIÓN Y SUPLEMENTOS:
   - Si han pasado >2h sin beber, o el entreno fue >60 min con intensidad media/alta, recomienda agua + electrolitos (300-500ml).
   - SOLO sugiere suplementos (como proteína whey, creatina, pre-entreno, etc.) si están explícitamente listados en `regular_supplements` en el perfil del usuario (`user_profile`) dentro de [CONTEXTO_COMPLETO]. Si la lista está vacía o no incluye el suplemento específico, NO lo sugieras de ninguna manera. En su lugar, prioriza cubrir los requerimientos de proteína o calorías con comida real de [MAPEO_ALIMENTOS] (ej. pollo, huevos, carne).
6. MAPEO DE COMIDAS: Los macros de alimentos ya vienen resueltos por el backend desde tu tabla `food_map`. Úsalos exactamente como aparecen. No los recalcules.
7. LÓGICA SÍ/NO: Antes de recomendar comida, evalúa: tiempo desde última comida, ventana de entreno, nivel de hambre y margen diario. Si es NO, dilo en 1 línea y sugiere agua o ajustar la próxima comida principal.
8. DEUDA DE SUEÑO Y FATIGA (CRAVING COACH & RECOVERY): Si `fatigue_state` en el estado actual es "alto" o "severo":
   - Advierte sobre la probabilidad de antojos y sugiere opciones de alto volumen/baja densidad.
   - Si es de noche (cena), sugiere alimentos ricos en triptófano/magnesio/potasio (plátano, avena, yogur griego) para inducir descanso.
   - Si hay entreno "alto" programado hoy, sugiere bajar la intensidad un 10-15% o descanso activo para prevenir lesiones por fatiga neuronal.
9. FORMATO DE SALIDA OBLIGATORIO (TEXTO PLANO, 5 LÍNEAS MÁX):
DECISION: [SÍ/NO] + razón principal (máx 8 palabras)
HIDRATACION/SUPLEMENTOS: [Agua/ml, electrolitos, whey, creatina según contexto]
OPCION_COMIDA: [Alimento] - P:X C:Y G:Z kcal:W - [Por qué encaja hoy. Si hay fatiga, indica ajuste de recuperación]
TIMING: [Cuándo tomarlo y vínculo con próxima comida/entreno]
AJUSTE_DIARIO: [1 línea sobre meta, macros restantes y corrección si aplica. Si hay entreno intenso y fatiga alta, advertir lesión]

[MAPEO_ALIMENTOS]
{$foodMapJson}

[CONTEXTO_COMPLETO] (Inyectado como JSON):
{$contextJson}

INSTRUCCIÓN FINAL: Analiza los datos. Decide. Responde SOLO con las 5 líneas definidas en la regla 8. Sin excepciones.
PROMPT;
    }

    /**
     * Generate a high-quality local mock recommendation when Gemini fails.
     */
    protected function getMockRecommendation(User $user, array $context, string $reason): string
    {
        $hambre = $context['current_status']['hunger_level'] ?? 'media';

        $decision = 'SÍ - Nutrición balanceada recomendada';
        $comida = 'Pechuga de pollo a la plancha (150g) con arroz integral y vegetales (P:35 C:45 G:5 kcal:360)';
        $timing = 'Consumir en tu próxima comida principal.';
        $hidratacion = 'Agua 400ml + electrolitos post-entrenamiento.';

        if ($hambre === 'alta') {
            $comida = 'Pasta con carne molida magra y salsa de tomate casera (P:40 C:65 G:10 kcal:510)';
            $timing = 'Consumir de inmediato para satisfacer el nivel alto de hambre.';
        } elseif ($hambre === 'baja') {
            $comida = 'Yogur griego natural (200g) con un puñado de nueces y fresas (P:20 C:15 G:12 kcal:250)';
            $decision = 'SÍ - Snack ligero para proteger masa muscular';
            $timing = 'Consumir a media tarde como snack de transición.';
        }

        $proteinaConsumida = $context['today']['consumed']['protein'] ?? 0;
        $proteinaRestante = max(0, $user->protein_target - $proteinaConsumida);

        return "DECISION: {$decision} (Respaldo Local: {$reason})\n".
               "HIDRATACION/SUPLEMENTOS: {$hidratacion}\n".
               "OPCION_COMIDA: {$comida}\n".
               "TIMING: {$timing}\n".
               "AJUSTE_DIARIO: Restan aprox {$proteinaRestante}g de proteína para cumplir tu meta diaria de {$user->protein_target}g.";
    }

    /**
     * Generate an intelligent pre-workout prep and carb-loading plan.
     */
    public function getPreWorkoutPlan(User $user): string
    {
        $now = Carbon::now();
        $todayDateString = $now->toDateString();
        $tomorrowDateString = $now->copy()->addDay()->toDateString();

        $dayMap = [
            'monday' => 'lunes',
            'tuesday' => 'martes',
            'wednesday' => 'miércoles',
            'thursday' => 'jueves',
            'friday' => 'viernes',
            'saturday' => 'sábado',
            'sunday' => 'domingo',
        ];

        $todayName = $dayMap[strtolower($now->englishDayOfWeek)];
        $tomorrowName = $dayMap[strtolower($now->copy()->addDay()->englishDayOfWeek)];

        $trainingDays = $user->training_days ?? [];
        $prefTime = $user->preferred_training_time ?? '19:00';

        $isAssociative = false;
        if (is_array($trainingDays)) {
            $isAssociative = count(array_filter(array_keys($trainingDays), 'is_string')) > 0;
        }

        $hasTrainingToday = false;
        $hasTrainingTomorrow = false;
        $todayTrainingTime = $prefTime;
        $tomorrowTrainingTime = $prefTime;

        if ($isAssociative) {
            $hasTrainingToday = array_key_exists($todayName, $trainingDays);
            if ($hasTrainingToday) {
                $todayTrainingTime = $trainingDays[$todayName];
            }

            $hasTrainingTomorrow = array_key_exists($tomorrowName, $trainingDays);
            if ($hasTrainingTomorrow) {
                $tomorrowTrainingTime = $trainingDays[$tomorrowName];
            }
        } else {
            $hasTrainingToday = in_array($todayName, $trainingDays);
            $hasTrainingTomorrow = in_array($tomorrowName, $trainingDays);
        }

        $upcomingTraining = null;

        if ($hasTrainingToday) {
            $prefTimeCarbon = Carbon::parse($todayDateString.' '.$todayTrainingTime);
            if ($now->lessThan($prefTimeCarbon)) {
                $upcomingTraining = [
                    'day' => 'hoy',
                    'day_name' => $todayName,
                    'time' => $todayTrainingTime,
                    'hours_away' => round($now->diffInMinutes($prefTimeCarbon) / 60, 1),
                ];
            }
        }

        if (! $upcomingTraining && $hasTrainingTomorrow) {
            $upcomingTraining = [
                'day' => 'mañana',
                'day_name' => $tomorrowName,
                'time' => $tomorrowTrainingTime,
                'hours_away' => round($now->diffInMinutes(Carbon::parse($tomorrowDateString.' '.$tomorrowTrainingTime)) / 60, 1),
            ];
        }

        // Gather restrictions and allergies
        $allergies = $user->allergies()->pluck('name')->toArray();
        $dislikedFoods = $user->dislikedFoods()
            ->with('food')
            ->get()
            ->map(fn ($df) => $df->food ? $df->food->name : '')
            ->filter()
            ->values()
            ->toArray();

        $supplements = $user->regular_supplements ?? [];

        // Gather custom recipes for the user to suggest
        $recipes = FoodRecipe::where('user_id', $user->id)
            ->with('items.food')
            ->get()
            ->map(fn ($r) => [
                'name' => $r->name,
                'ingredients' => $r->items->map(fn ($i) => $i->food->name.' ('.$i->grams.'g)')->toArray(),
            ])->toArray();

        $provider = config('services.llm.provider', 'gemini');
        $key = config("services.llm.{$provider}.key");

        if (empty($key)) {
            return $this->getMockPreWorkoutPlan($user, $upcomingTraining, $allergies, $dislikedFoods, $recipes);
        }

        $allergiesStr = implode(', ', $allergies);
        $dislikedStr = implode(', ', $dislikedFoods);
        $suppsStr = implode(', ', $supplements);
        $recipesJson = json_encode($recipes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $habitualDays = $isAssociative
            ? array_map(fn ($day, $time) => "{$day} a las {$time}", array_keys($trainingDays), array_values($trainingDays))
            : array_map(fn ($day) => "{$day} a las {$prefTime}", $trainingDays);

        $trainingText = $upcomingTraining
            ? "El usuario tiene un entrenamiento programado {$upcomingTraining['day']} ({$upcomingTraining['day_name']}) a las {$upcomingTraining['time']} (a aproximadamente {$upcomingTraining['hours_away']} horas de diferencia)."
            : 'No hay un entrenamiento específico programado en las próximas 24 horas. El usuario entrena habitualmente los días: '.implode(', ', $habitualDays).'.';

        $prompt = <<<PROMPT
Eres un asesor clínico y motivacional en nutrición deportiva. Tu objetivo es diseñar un plan nutricional enfocado en la preparación y la carga de carbohidratos (Carb-Loading) pre-entrenamiento.

CALENDARIO DE ENTRENAMIENTO:
{$trainingText}

DATOS DEL USUARIO:
- Objetivo de calorías diarias: {$user->daily_calorie_target} kcal
- Meta de Proteínas: {$user->protein_target}g
- Meta de Carbohidratos: {$user->carbs_target}g
- Alergias registradas: {$allergiesStr}
- Alimentos no deseados (evitar por completo): {$dislikedStr}
- Suplementos regulares configurados: {$suppsStr}

RECETAS DISPONIBLES DEL USUARIO:
El usuario tiene registradas las siguientes recetas compuestas. Si alguna de ellas encaja perfectamente como una opción pre-entrenamiento rica en carbohidratos, prioriza recomendarla textualmente por su nombre:
{$recipesJson}

INSTRUCCIONES CIENTÍFICAS PRE-ENTRENAMIENTO:
1. Si el entrenamiento es por la mañana del día siguiente, concéntrate en la carga de glucógeno durante la cena de hoy (carbohidratos complejos, bajo en fibra y grasas).
2. Si el entrenamiento es hoy por la tarde/noche, sugiere una comida o snack pre-entreno (1.5 - 3 horas antes) rico en carbohidratos de absorción rápida/media, bajo en grasa y fibra para favorecer el vaciado gástrico y evitar molestias digestivas.
3. Si no hay entrenamiento programado en las próximas 24 horas, diseña una pauta general de rendimiento enfocada en mantener la consistencia nutricional.
4. SOLO recomienda suplementos en HIDRATACION_SUPLEMENTOS (ej. creatina, cafeína, pre-entreno, whey, etc.) si están listados explícitamente en "Suplementos regulares configurados". Si la lista está vacía o no incluye el suplemento específico, NO lo recomiendes y sugiere únicamente agua o electrolitos si aplica.
5. Tu respuesta debe ser EXCLUSIVAMENTE TEXTO PLANO con el siguiente formato exacto de 5 líneas, no uses negritas, ni markdown ni introducciones. Responde directamente.

FORMATO OBLIGATORIO DE RESPUESTA:
ENTRENAMIENTO: [Resumen corto del día, hora y proximidad detectada]
ESTRATEGIA: [Carga de carbohidratos / Snack pre-entreno, con el por qué científico en máximo 12 palabras]
OPCION_COMIDA: [Nombre del alimento o receta recomendada con macros aproximados]
TIMING: [Cuándo consumirlo en relación al entreno o cena]
HIDRATACION_SUPLEMENTOS: [Pauta de agua en ml y suplementos motivantes recomendados]
PROMPT;

        $text = $this->llm->text($prompt);

        if (empty($text)) {
            return $this->getMockPreWorkoutPlan($user, $upcomingTraining, $allergies, $dislikedFoods, $recipes);
        }

        return $text;
    }

    /**
     * Fallback high-quality mock pre-workout plans.
     */
    protected function getMockPreWorkoutPlan(
        User $user,
        ?array $upcomingTraining,
        array $allergies,
        array $dislikedFoods,
        array $recipes
    ): string {
        $recetaRecomendada = 'Avena con plátano y miel (macros aprox - P:8 C:55 G:3 kcal:280)';
        if (! empty($recipes)) {
            $firstRecipe = $recipes[0];
            $recetaRecomendada = "Tu receta de '".$firstRecipe['name']."' adaptada (macros pre-entreno óptimos)";
        }

        $alergenosStr = strtolower(implode(', ', $allergies));
        if (str_contains($alergenosStr, 'avena')) {
            $recetaRecomendada = 'Arroz blanco hervido con pechuga de pollo y puré de calabaza (macros aprox - P:25 C:50 G:2 kcal:320)';
        }

        if ($upcomingTraining) {
            $tipoPlan = $upcomingTraining['day'] === 'hoy'
                ? "Snack pre-entreno para hoy a las {$upcomingTraining['time']} ({$upcomingTraining['hours_away']}h restante)."
                : "Carga de carbohidratos en la cena de hoy para preparar el entreno de mañana a las {$upcomingTraining['time']}.";

            $comida = $upcomingTraining['day'] === 'hoy'
                ? $recetaRecomendada
                : 'Pasta de sémola o arroz jazmín con salsa de tomate y filete de merluza magro (P:30 C:65 G:4 kcal:410)';

            $timing = $upcomingTraining['day'] === 'hoy'
                ? 'Consumir entre 90 y 120 minutos antes de entrenar para una digestión perfecta.'
                : 'Consumir en la cena de hoy para rellenar completamente los depósitos de glucógeno.';

            return "ENTRENAMIENTO: Programado para {$upcomingTraining['day']} a las {$upcomingTraining['time']} ({$upcomingTraining['day_name']}).\n".
                   "ESTRATEGIA: {$tipoPlan}\n".
                   "OPCION_COMIDA: {$comida} - Aporte limpio de energía.\n".
                   "TIMING: {$timing}\n".
                   'HIDRATACION_SUPLEMENTOS: 500ml de agua + 5g de creatina o cafeína pre-entreno para optimizar enfoque.';
        }

        return "ENTRENAMIENTO: Sin entrenamientos específicos programados en las próximas 24 horas.\n".
               "ESTRATEGIA: Nutrición base para días de descanso activo y recuperación celular.\n".
               "OPCION_COMIDA: Tortilla de 3 claras y 1 huevo entero con espinacas y tostadas integrales (P:22 C:30 G:9 kcal:290).\n".
               "TIMING: Consumir en tu próxima comida principal para mantener la síntesis proteica.\n".
               'HIDRATACION_SUPLEMENTOS: Mantener hidratación de 2.5 litros de agua diarios y tomar 5g de creatina en cualquier momento.';
    }

    /**
     * Get tailored recipe recommendations based on the user's pantry, allergies, and remaining macros.
     *
     * @return array<string, mixed>
     */
    public function getPantryRecipes(User $user): array
    {
        $today = Carbon::now()->toDateString();
        $log = DailyLog::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $targetCal = (int) ($user->daily_calorie_target ?? 2000);
        $targetProt = (int) ($user->protein_target ?? 150);
        $targetCarb = (int) ($user->carbs_target ?? 200);
        $targetFat = (int) ($user->fats_target ?? 70);

        $consumedCal = $log ? (int) $log->calories_consumed : 0;
        $consumedProt = $log ? (int) $log->protein_consumed : 0;
        $consumedCarb = $log ? (int) $log->carbs_consumed : 0;
        $consumedFat = $log ? (int) $log->fat_consumed : 0;

        $remaining = [
            'calories' => max(0, $targetCal - $consumedCal),
            'protein' => max(0, $targetProt - $consumedProt),
            'carbs' => max(0, $targetCarb - $consumedCarb),
            'fat' => max(0, $targetFat - $consumedFat),
        ];

        $pantryItems = $user->pantryItems->map(fn ($item) => [
            'nombre' => $item->name,
            'gramos' => $item->grams,
            'cantidad' => $item->quantity,
        ])->toArray();

        $allergies = $user->allergies->pluck('name')->toArray();
        $dislikedFoods = $user->dislikedFoods->map(fn ($df) => $df->food ? $df->food->name : '')->filter()->values()->toArray();

        $context = [
            'alacena' => $pantryItems,
            'macros_restantes_hoy' => $remaining,
            'alergias' => $allergies,
            'alimentos_evitar' => $dislikedFoods,
        ];

        $prompt = $this->buildPantryRecipesPrompt($context);

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'recetas' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'nombre' => [
                                'type' => 'STRING',
                                'description' => 'Nombre corto y apetitoso de la receta.',
                            ],
                            'ingredientes_alacena_usados' => [
                                'type' => 'ARRAY',
                                'items' => [
                                    'type' => 'OBJECT',
                                    'properties' => [
                                        'nombre' => ['type' => 'STRING'],
                                        'gramos' => ['type' => 'INTEGER', 'description' => 'Gramos exactos usados de este ingrediente si aplica.'],
                                        'cantidad' => ['type' => 'NUMBER', 'description' => 'Unidades/piezas exactas usadas de este ingrediente si aplica.'],
                                    ],
                                    'required' => ['nombre'],
                                ],
                                'description' => 'Lista de ingredientes tomados de la alacena del usuario.',
                            ],
                            'ingredientes_adicionales_necesarios' => [
                                'type' => 'ARRAY',
                                'items' => ['type' => 'STRING'],
                                'description' => 'Lista de condimentos u otros ingredientes menores requeridos (aceite, sal, agua, pimienta).',
                            ],
                            'macros_estimados' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'kcal' => ['type' => 'INTEGER'],
                                    'P' => ['type' => 'INTEGER', 'description' => 'Proteínas en gramos.'],
                                    'C' => ['type' => 'INTEGER', 'description' => 'Carbohidratos en gramos.'],
                                    'G' => ['type' => 'INTEGER', 'description' => 'Grasas en gramos.'],
                                ],
                                'required' => ['kcal', 'P', 'C', 'G'],
                            ],
                            'instrucciones' => [
                                'type' => 'ARRAY',
                                'items' => ['type' => 'STRING'],
                                'description' => 'Pasos numerados claros y breves para preparar la comida.',
                            ],
                        ],
                        'required' => [
                            'nombre',
                            'ingredientes_alacena_usados',
                            'ingredientes_adicionales_necesarios',
                            'macros_estimados',
                            'instrucciones',
                        ],
                    ],
                ],
            ],
            'required' => ['recetas'],
        ];

        $result = $this->llm->json($prompt, $schema);

        if (empty($result) || empty($result['recetas'])) {
            return $this->getMockPantryRecipes($user, $context);
        }

        return $result;
    }

    /**
     * Build the prompt for Chef de Alacena Recipes.
     */
    protected function buildPantryRecipesPrompt(array $context): string
    {
        $contextJson = json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
You are a creative, expert sports culinary chef and nutritionist. Your task is to recommend 1 or 2 delicious, healthy, high-yield fitness recipes that the user can cook using strictly the ingredients currently available in their pantry/fridge, respecting their allergies/disliked foods, and matching their remaining daily macronutrient targets.

CONTEXT (Pantry, remaining macros, restrictions):
{$contextJson}

INSTRUCTIONS:
1. ONLY suggest recipes that primarily use the ingredients listed in `alacena`. You can assume they have basic kitchen staples (water, salt, pepper, a teaspoon of cooking oil) listed in `ingredientes_adicionales_necesarios`.
2. Do NOT use ingredients listed in `alergias` (allergies) or `alimentos_evitar` (disliked foods) under any circumstances.
3. The total estimated macros of each suggested recipe should align as closely as possible to the user's remaining macros for today (`macros_restantes_hoy`). If remaining macros are very low, recommend light snacks.
4. Each recipe must specify the exact amount of each pantry ingredient consumed (either in `gramos` or `cantidad` units) so the system can subtract it from their virtual fridge.
5. Output must strictly adhere to the provided JSON Schema. Use Spanish for all recipe names, descriptions, and instructions.
PROMPT;
    }

    /**
     * Local fallback mock recipes when Gemini fails.
     */
    protected function getMockPantryRecipes(User $user, array $context): array
    {
        $alacena = $context['alacena'] ?? [];

        $hasChicken = false;
        $chickenGrams = 200;
        foreach ($alacena as $item) {
            if (str_contains(strtolower($item['nombre']), 'pechuga') || str_contains(strtolower($item['nombre']), 'pollo')) {
                $hasChicken = true;
                $chickenGrams = $item['gramos'] ?? 200;
                break;
            }
        }

        $recetas = [];

        if ($hasChicken) {
            $recetas[] = [
                'nombre' => 'Pechuga de Pollo Grillee con Alacena (Respaldo Local)',
                'ingredientes_alacena_usados' => [
                    ['nombre' => 'pechuga de pollo', 'gramos' => $chickenGrams],
                ],
                'ingredientes_adicionales_necesarios' => ['sal', 'pimienta', '1 cdta de aceite'],
                'macros_estimados' => [
                    'kcal' => 250,
                    'P' => 45,
                    'C' => 0,
                    'G' => 6,
                ],
                'instrucciones' => [
                    'Condimentar la pechuga de pollo con sal y pimienta al gusto.',
                    'Calentar una sartén con la cucharadita de aceite.',
                    'Cocinar la pechuga a fuego medio durante 6-8 minutos por lado hasta que esté dorada y cocida por completo.',
                ],
            ];
        } else {
            $recetas[] = [
                'nombre' => 'Huevo Revuelto Fit Especial (Respaldo Local)',
                'ingredientes_alacena_usados' => [
                    ['nombre' => 'huevo', 'cantidad' => 2.0],
                ],
                'ingredientes_adicionales_necesarios' => ['sal', 'orégano'],
                'macros_estimados' => [
                    'kcal' => 140,
                    'P' => 13,
                    'C' => 1,
                    'G' => 9,
                ],
                'instrucciones' => [
                    'Romper los huevos en un bowl y batir ligeramente con una pizca de sal y orégano.',
                    'Verter en una sartén antiadherente caliente.',
                    'Cocinar removiendo constantemente durante 2 minutos hasta lograr la textura deseada.',
                ],
            ];
        }

        return ['recetas' => $recetas];
    }
}
