<?php

namespace App\Http\Controllers;

use App\Models\Workout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class WorkoutController extends Controller
{
    /**
     * Display the workout logging view.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = Carbon::today()->toDateString();

        // Active incomplete workout
        $activeWorkout = $user->workouts()
            ->whereDate('date', $today)
            ->where('skipped', false)
            ->where('duration_minutes', 0)
            ->first();

        // History of completed or skipped workouts (last 10)
        $logs = $user->workouts()
            ->latest('date')
            ->latest('start_time')
            ->take(10)
            ->get();

        return view('workouts.index', compact('activeWorkout', 'logs'));
    }

    /**
     * Start a new workout session ("Empecé a entrenar").
     */
    public function startWorkout(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $today = Carbon::today()->toDateString();

        // Check if there is already an active incomplete workout today
        $activeWorkout = $user->workouts()
            ->whereDate('date', $today)
            ->where('skipped', false)
            ->where('duration_minutes', 0)
            ->first();

        if ($activeWorkout) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Ya tienes una sesión de entrenamiento activa abierta para hoy.',
                    'workout' => $activeWorkout,
                ], 200);
            }

            return redirect()->route('workouts.index')
                ->with('warning', 'Ya tienes una sesión de entrenamiento activa abierta para hoy.');
        }

        $now = Carbon::now();
        $hour = $now->hour;

        // Calculate period dynamically based on hour
        $period = 'mañana';
        if ($hour >= 12 && $hour < 19) {
            $period = 'tarde';
        } elseif ($hour >= 19 || $hour < 5) {
            $period = 'noche';
        }

        $workout = Workout::create([
            'user_id' => $user->id,
            'date' => $today,
            'start_time' => $now->toTimeString(),
            'period' => $period,
            'muscular_groups' => [],
            'intensity' => 'media',
            'duration_minutes' => 0,
            'skipped' => false,
        ]);

        $workout->refresh();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Sesión de entrenamiento iniciada con éxito. ¡A darlo todo!',
                'workout' => $workout,
            ], 201);
        }

        return redirect()->route('workouts.index')
            ->with('success', '¡Sesión de entrenamiento iniciada con éxito! A darlo todo 💪🔥');
    }

    /**
     * End an active workout session ("Terminé de entrenar").
     */
    public function endWorkout(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $today = Carbon::today()->toDateString();

        $rules = [
            'muscular_groups' => ['required', 'array', 'min:1'],
            'muscular_groups.*' => ['required', 'string'],
            'intensity' => ['required', 'string', 'in:baja,media,alta'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Error de validación',
                    'errors' => $validator->errors(),
                ], 422);
            }
            $validated = $validator->validated();
        } else {
            $validated = $request->validate($rules);
        }

        // Find the most recent active incomplete workout for today
        $activeWorkout = $user->workouts()
            ->whereDate('date', $today)
            ->where('skipped', false)
            ->where('duration_minutes', 0)
            ->latest('start_time')
            ->first();

        if (! $activeWorkout) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'No se encontró ninguna sesión de entrenamiento activa hoy. Por favor, inicia el entrenamiento primero.',
                ], 400);
            }

            return redirect()->route('workouts.index')
                ->with('error', 'No se encontró ninguna sesión de entrenamiento activa hoy. Por favor, inicia el entrenamiento primero.');
        }

        $now = Carbon::now();

        // Calculate duration automatically if not explicitly provided
        $duration = $request->input('duration_minutes');
        if ($duration === null) {
            $startTime = Carbon::parse($activeWorkout->date->toDateString().' '.$activeWorkout->start_time);
            $duration = (int) $startTime->diffInMinutes($now);
            if ($duration <= 0) {
                $duration = 1; // Minimum 1 minute
            }
        }

        // Normalize muscular groups
        $groups = array_map(function ($g) {
            return trim(strtolower($g));
        }, $request->input('muscular_groups'));

        $activeWorkout->update([
            'muscular_groups' => $groups,
            'intensity' => $request->input('intensity'),
            'duration_minutes' => $duration,
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Sesión de entrenamiento guardada y finalizada con éxito. ¡Gran trabajo!',
                'workout' => $activeWorkout,
            ], 200);
        }

        return redirect()->route('workouts.index')
            ->with('success', '¡Sesión de entrenamiento guardada con éxito! Gran trabajo 🌟🏆');
    }

    /**
     * Skip today's workout session ("No fui a entrenar").
     */
    public function skipWorkout(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $today = Carbon::today()->toDateString();

        // Check if a workout log already exists for today
        $existingWorkout = $user->workouts()
            ->whereDate('date', $today)
            ->first();

        $now = Carbon::now();
        $hour = $now->hour;

        // Calculate period dynamically based on hour
        $period = 'mañana';
        if ($hour >= 12 && $hour < 19) {
            $period = 'tarde';
        } elseif ($hour >= 19 || $hour < 5) {
            $period = 'noche';
        }

        if ($existingWorkout) {
            $existingWorkout->update([
                'skipped' => true,
                'duration_minutes' => 0,
                'muscular_groups' => [],
                'intensity' => 'ninguna',
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Entrenamiento de hoy marcado como saltado.',
                    'workout' => $existingWorkout,
                ], 200);
            }

            return redirect()->route('workouts.index')
                ->with('success', 'Entrenamiento de hoy marcado como saltado.');
        }

        $workout = Workout::create([
            'user_id' => $user->id,
            'date' => $today,
            'start_time' => $now->toTimeString(),
            'period' => $period,
            'muscular_groups' => [],
            'intensity' => 'ninguna',
            'duration_minutes' => 0,
            'skipped' => true,
        ]);

        $workout->refresh();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Entrenamiento de hoy registrado como inasistencia/saltado.',
                'workout' => $workout,
            ], 200);
        }

        return redirect()->route('workouts.index')
            ->with('success', 'Entrenamiento de hoy registrado como inasistencia/saltado.');
    }
}
