<?php

namespace App\Http\Controllers;

use App\Models\Food;
use App\Models\UserAllergy;
use App\Models\UserDislikedFood;
use App\Services\LlmService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProfileConfigController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected LlmService $llm) {}

    /**
     * Get the user's profile configuration view or JSON response.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Pluck allergy names
        $allergies = $user->allergies()->pluck('name')->toArray();

        // Map disliked foods to their names
        $dislikedFoods = $user->dislikedFoods()
            ->with('food')
            ->get()
            ->map(function (UserDislikedFood $df) {
                return $df->food ? $df->food->name : '';
            })
            ->filter()
            ->values()
            ->toArray();

        if ($request->expectsJson()) {
            return response()->json([
                'allergies' => $allergies,
                'disliked_foods' => $dislikedFoods,
                'regular_supplements' => $user->regular_supplements ?? [],
                'weight_kg' => $user->weight_kg ? (float) $user->weight_kg : null,
                'height_cm' => $user->height_cm ? (float) $user->height_cm : null,
                'age' => $user->age ? (int) $user->age : null,
                'gender' => $user->gender,
                'target' => $user->target,
                'daily_calorie_target' => $user->daily_calorie_target ? (int) $user->daily_calorie_target : null,
                'protein_target' => $user->protein_target ? (int) $user->protein_target : null,
                'carbs_target' => $user->carbs_target ? (int) $user->carbs_target : null,
                'fats_target' => $user->fats_target ? (int) $user->fats_target : null,
                'training_days' => $user->training_days ?? [],
                'preferred_training_time' => $user->preferred_training_time,
                'sleep_time' => $user->sleep_time,
                'wake_time' => $user->wake_time,
            ]);
        }

        return view('profile.config', compact('user', 'allergies', 'dislikedFoods'));
    }

    /**
     * Update the user's profile configuration.
     */
    public function update(Request $request)
    {
        $rules = [
            'allergies' => ['nullable', 'array'],
            'allergies.*' => ['required', 'string', 'max:255'],
            'disliked_foods' => ['nullable', 'array'],
            'disliked_foods.*' => ['required', 'string', 'max:255'],
            'regular_supplements' => ['nullable', 'array'],
            'regular_supplements.*' => ['required', 'string', 'max:255'],

            // Profile fields
            'weight_kg' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'height_cm' => ['nullable', 'numeric', 'min:1', 'max:300'],
            'age' => ['nullable', 'integer', 'min:1', 'max:120'],
            'gender' => ['nullable', 'string', 'in:male,female,masculino,femenino,hombre,mujer'],
            'target' => ['nullable', 'string', 'in:muscle_gain,fat_loss,maintenance'],
            'daily_calorie_target' => ['nullable', 'integer', 'min:500', 'max:10000'],
            'protein_target' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'carbs_target' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'fats_target' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'calculate_macros_with_ia' => ['nullable', 'boolean'],
            'training_days' => ['nullable', 'array'],
            'preferred_training_time' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'sleep_time' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'wake_time' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
        ];

        if ($request->expectsJson()) {
            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Error de validación',
                    'errors' => $validator->errors(),
                ], 422);
            }
        } else {
            $request->validate($rules);
        }

        $trainingDays = $request->input('training_days');
        if (! empty($trainingDays)) {
            $isAssociative = count(array_filter(array_keys($trainingDays), 'is_string')) > 0;
            $validDays = ['lunes', 'martes', 'miércoles', 'miercoles', 'jueves', 'viernes', 'sábado', 'sabado', 'domingo'];

            if ($isAssociative) {
                foreach ($trainingDays as $day => $time) {
                    if (! in_array(strtolower($day), $validDays)) {
                        if ($request->expectsJson()) {
                            return response()->json([
                                'message' => 'Error de validación',
                                'errors' => ['training_days' => ["El día '{$day}' no es un día de la semana válido."]],
                            ], 422);
                        }

                        return back()->withErrors(['training_days' => "El día '{$day}' no es un día de la semana válido."])->withInput();
                    }
                    if (! preg_match('/^\d{2}:\d{2}$/', $time)) {
                        if ($request->expectsJson()) {
                            return response()->json([
                                'message' => 'Error de validación',
                                'errors' => ['training_days' => ["La hora '{$time}' para el día '{$day}' debe estar en formato HH:MM."]],
                            ], 422);
                        }

                        return back()->withErrors(['training_days' => "La hora '{$time}' para el día '{$day}' debe estar en formato HH:MM."])->withInput();
                    }
                }
            } else {
                foreach ($trainingDays as $day) {
                    if (! in_array(strtolower($day), $validDays)) {
                        if ($request->expectsJson()) {
                            return response()->json([
                                'message' => 'Error de validación',
                                'errors' => ['training_days' => ["El día '{$day}' no es un día de la semana válido."]],
                            ], 422);
                        }

                        return back()->withErrors(['training_days' => ["El día '{$day}' no es un día de la semana válido."]])->withInput();
                    }
                }
            }
        }

        $user = $request->user();
        $calculateMacrosWithIa = filter_var($request->input('calculate_macros_with_ia', false), FILTER_VALIDATE_BOOLEAN);

        $weight = $request->input('weight_kg', $user->weight_kg);
        $height = $request->input('height_cm', $user->height_cm);
        $age = $request->input('age', $user->age);
        $target = $request->input('target', $user->target);

        if ($calculateMacrosWithIa) {
            if (empty($weight) || empty($height) || empty($age) || empty($target)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Error de validación',
                        'errors' => [
                            'calculate_macros_with_ia' => ['Para calcular los macros automáticamente, debes proporcionar peso_kg, altura_cm, edad (age) y objetivo (target) en tu perfil.'],
                        ],
                    ], 422);
                }

                return back()->withErrors([
                    'calculate_macros_with_ia' => 'Para calcular los macros automáticamente, debes proporcionar peso, altura, edad y objetivo en tu perfil.',
                ])->withInput();
            }
        }

        DB::transaction(function () use ($request, $user, $calculateMacrosWithIa, $weight, $height, $age, $target) {
            // 1. Sync Allergies
            $user->allergies()->delete();
            $allergies = $request->input('allergies', []);
            foreach ($allergies as $allergyName) {
                UserAllergy::create([
                    'user_id' => $user->id,
                    'name' => trim(strtolower($allergyName)),
                ]);
            }

            // 2. Sync Disliked Foods
            $user->dislikedFoods()->delete();
            $dislikedFoods = $request->input('disliked_foods', []);
            foreach ($dislikedFoods as $foodName) {
                $trimmedName = trim(strtolower($foodName));

                // Find or create a placeholder food item
                $food = Food::firstOrCreate(
                    ['name' => $trimmedName],
                    [
                        'calories' => 0,
                        'protein' => 0.0,
                        'carbs' => 0.0,
                        'fats' => 0.0,
                        'default_grams' => 100,
                    ]
                );

                UserDislikedFood::create([
                    'user_id' => $user->id,
                    'food_id' => $food->id,
                ]);
            }

            // 3. Sync Regular Supplements
            $user->regular_supplements = $request->input('regular_supplements', []);

            // 4. Sync physical and training profiles directly to User model
            if ($request->has('weight_kg')) {
                $user->weight_kg = $request->input('weight_kg');
            }
            if ($request->has('height_cm')) {
                $user->height_cm = $request->input('height_cm');
            }
            if ($request->has('age')) {
                $user->age = $request->input('age');
            }
            if ($request->has('gender')) {
                $gender = strtolower($request->input('gender'));
                if (in_array($gender, ['masculino', 'hombre'])) {
                    $gender = 'male';
                } elseif (in_array($gender, ['femenino', 'mujer'])) {
                    $gender = 'female';
                }
                $user->gender = $gender;
            }
            if ($request->has('target')) {
                $user->target = $request->input('target');
            }

            if ($calculateMacrosWithIa) {
                $schema = [
                    'type' => 'OBJECT',
                    'properties' => [
                        'daily_calorie_target' => ['type' => 'INTEGER'],
                        'protein_target' => ['type' => 'INTEGER'],
                        'carbs_target' => ['type' => 'INTEGER'],
                        'fats_target' => ['type' => 'INTEGER'],
                    ],
                    'required' => ['daily_calorie_target', 'protein_target', 'carbs_target', 'fats_target'],
                ];

                $prompt = "El usuario de nutrición deportiva tiene el siguiente perfil físico:
- Peso: {$weight} kg
- Altura: {$height} cm
- Edad: {$age} años
- Sexo/Género: ".($user->gender === 'female' ? 'mujer/femenino' : 'hombre/masculino')."
- Objetivo: {$target} ('muscle_gain' = ganar masa muscular/volumen, 'fat_loss' = perder grasa/definición, 'maintenance' = mantener peso/mantenimiento)

Calcula sus objetivos diarios de calorías, proteína, carbohidratos y grasa, considerando pautas de nutrición deportiva de alta calidad (ej. proteína entre 1.8g y 2.2g por kg, grasa entre 0.8g y 1.2g por kg, calorías con superávit o déficit moderado según corresponda, y carbohidratos para completar el resto).";

                $macros = $this->llm->json($prompt, $schema);

                if (empty($macros) || ! isset($macros['daily_calorie_target'])) {
                    // Fallback Local de alta fidelidad si la IA falla
                    $genderOffset = ($user->gender === 'female') ? -161 : 5;
                    $bmr = (10 * $weight) + (6.25 * $height) - (5 * $age) + $genderOffset;
                    $tdee = (int) ($bmr * 1.375); // Multiplicador de actividad moderada

                    if ($target === 'muscle_gain') {
                        $calories = $tdee + 350;
                        $protein = (int) ($weight * 2.0);
                        $fats = (int) ($weight * 1.0);
                    } elseif ($target === 'fat_loss') {
                        $calories = $tdee - 450;
                        $protein = (int) ($weight * 2.2); // Mayor ingesta de proteína en definición para retener músculo
                        $fats = (int) ($weight * 0.9);
                    } else {
                        $calories = $tdee;
                        $protein = (int) ($weight * 1.8);
                        $fats = (int) ($weight * 1.0);
                    }

                    // Carbohidratos como la diferencia calórica restante: 1g carb = 4kcal, 1g protein = 4kcal, 1g fat = 9kcal
                    $remainingCalories = $calories - ($protein * 4) - ($fats * 9);
                    $carbs = (int) max(50, $remainingCalories / 4);

                    $macros = [
                        'daily_calorie_target' => $calories,
                        'protein_target' => $protein,
                        'carbs_target' => $carbs,
                        'fats_target' => $fats,
                    ];
                }

                // Guardar macros calculados
                $user->daily_calorie_target = $macros['daily_calorie_target'];
                $user->protein_target = $macros['protein_target'];
                $user->carbs_target = $macros['carbs_target'];
                $user->fats_target = $macros['fats_target'];
            } else {
                if ($request->has('daily_calorie_target')) {
                    $user->daily_calorie_target = $request->input('daily_calorie_target');
                }
                if ($request->has('protein_target')) {
                    $user->protein_target = $request->input('protein_target');
                }
                if ($request->has('carbs_target')) {
                    $user->carbs_target = $request->input('carbs_target');
                }
                if ($request->has('fats_target')) {
                    $user->fats_target = $request->input('fats_target');
                }
            }

            if ($request->has('training_days')) {
                $user->training_days = $request->input('training_days');
            }
            if ($request->has('preferred_training_time')) {
                $user->preferred_training_time = $request->input('preferred_training_time');
            }
            if ($request->has('sleep_time')) {
                $user->sleep_time = $request->input('sleep_time');
            }
            if ($request->has('wake_time')) {
                $user->wake_time = $request->input('wake_time');
            }

            $user->save();

            // 5. Sync to legacy UserProfile model for downstream compatibility
            $profile = $user->profile()->firstOrCreate([], [
                'peso_kg' => 70.0,
                'altura_cm' => 170.0,
                'objetivo' => 'mantenimiento',
                'calorias_objetivo' => 2000,
                'proteina_objetivo_g' => 140,
                'grasas_objetivo_g' => 60,
                'hora_dormir' => '23:00',
                'hora_levantarse' => '07:00',
            ]);

            $profileObjetivo = 'mantenimiento';
            if ($user->target === 'muscle_gain') {
                $profileObjetivo = 'musculatura';
            } elseif ($user->target === 'fat_loss') {
                $profileObjetivo = 'fat_loss';
            }

            $profile->update([
                'peso_kg' => $user->weight_kg ?? $profile->peso_kg,
                'altura_cm' => $user->height_cm ?? $profile->altura_cm,
                'objetivo' => $profileObjetivo,
                'calorias_objetivo' => $user->daily_calorie_target ?? $profile->calorias_objetivo,
                'proteina_objetivo_g' => $user->protein_target ?? $profile->proteina_objetivo_g,
                'grasas_objetivo_g' => $user->fats_target ?? $profile->grasas_objetivo_g,
                'hora_dormir' => $user->sleep_time ?? $profile->hora_dormir,
                'hora_levantarse' => $user->wake_time ?? $profile->hora_levantarse,
            ]);
        });

        if ($request->expectsJson()) {
            $updatedAllergies = $user->allergies()->pluck('name')->toArray();
            $updatedDisliked = $user->dislikedFoods()
                ->with('food')
                ->get()
                ->map(fn ($df) => $df->food ? $df->food->name : '')
                ->filter()
                ->values()
                ->toArray();

            return response()->json([
                'message' => 'Configuración de perfil actualizada con éxito',
                'allergies' => $updatedAllergies,
                'disliked_foods' => $updatedDisliked,
                'regular_supplements' => $user->regular_supplements ?? [],
                'weight_kg' => $user->weight_kg ? (float) $user->weight_kg : null,
                'height_cm' => $user->height_cm ? (float) $user->height_cm : null,
                'age' => $user->age ? (int) $user->age : null,
                'gender' => $user->gender,
                'target' => $user->target,
                'daily_calorie_target' => $user->daily_calorie_target ? (int) $user->daily_calorie_target : null,
                'protein_target' => $user->protein_target ? (int) $user->protein_target : null,
                'carbs_target' => $user->carbs_target ? (int) $user->carbs_target : null,
                'fats_target' => $user->fats_target ? (int) $user->fats_target : null,
                'training_days' => $user->training_days ?? [],
                'preferred_training_time' => $user->preferred_training_time,
                'sleep_time' => $user->sleep_time,
                'wake_time' => $user->wake_time,
            ]);
        }

        return redirect()->route('dashboard')->with('success', '¡Perfil deportivo actualizado con éxito! ⚡');
    }
}
