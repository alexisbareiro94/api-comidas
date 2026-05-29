<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\Meal;
use App\Models\Reminder;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Support\Carbon;

class ReminderEngine
{
    /**
     * The LLM service instance.
     */
    protected LlmService $llm;

    /**
     * Create a new service instance.
     */
    public function __construct(?LlmService $llm = null)
    {
        $this->llm = $llm ?? app(LlmService::class);
    }

    /**
     * Check and trigger reminders for a specific user.
     *
     * @return array<int, Reminder>
     */
    public function checkUser(User $user, ?string $nowString = null): array
    {
        $now = $nowString ? Carbon::parse($nowString) : Carbon::now();
        $todayDateString = $now->toDateString();
        $currentHour = $now->hour;

        // Constraint: Prevent triggers during the user's sleep window (default 23:00 - 07:00)
        // EXCEPT if the user has already logged a wake event today!
        $wokeUpToday = $user->sleepLogs()
            ->whereDate('date', $todayDateString)
            ->whereNotNull('woke_up_at')
            ->exists();

        $isSleeping = false;

        if (! $wokeUpToday) {
            $sleepTime = $user->sleep_time ?? '23:00';
            $wakeTime = $user->wake_time ?? '07:00';

            [$sleepHour, $sleepMin] = explode(':', $sleepTime);
            [$wakeHour, $wakeMin] = explode(':', $wakeTime);

            $sleepCarb = $now->copy()->setTime((int) $sleepHour, (int) $sleepMin, 0);
            $wakeCarb = $now->copy()->setTime((int) $wakeHour, (int) $wakeMin, 0);

            if ($sleepCarb->equalTo($wakeCarb)) {
                $isSleeping = false;
            } elseif ($sleepCarb->lessThan($wakeCarb)) {
                // E.g., sleep 01:00 to 08:00 (does not cross midnight)
                if ($now->greaterThanOrEqualTo($sleepCarb) && $now->lessThan($wakeCarb)) {
                    $isSleeping = true;
                }
            } else {
                // E.g., sleep 23:00 to 07:00 (crosses midnight)
                if ($now->greaterThanOrEqualTo($sleepCarb) || $now->lessThan($wakeCarb)) {
                    $isSleeping = true;
                }
            }
        }

        if ($isSleeping) {
            return [];
        }

        $triggered = [];

        // 1. Fetch user data for today
        $log = DailyLog::where('user_id', $user->id)
            ->whereDate('date', $todayDateString)
            ->first();

        $workoutToday = Workout::where('user_id', $user->id)
            ->whereDate('date', $todayDateString)
            ->first();

        $lastMeal = Meal::where('user_id', $user->id)
            ->where('eaten_at', '<=', $now)
            ->latest('eaten_at')
            ->first();

        $targetCalorias = $user->daily_calorie_target ?? 2000;
        $targetProtein = $user->protein_target ?? 150;
        $targetCarbs = $user->carbs_target ?? 200;

        $consumedCalorias = $log ? (int) $log->calories_consumed : 0;
        $consumedProtein = $log ? (int) $log->protein_consumed : 0;
        $consumedCarbs = $log ? (int) $log->carbs_consumed : 0;

        // --- RULE 1: Meal Inactivity (5+ hours since last meal) ---
        $minutesSinceLastMeal = null;
        if ($lastMeal) {
            $minutesSinceLastMeal = abs((int) $now->diffInMinutes($lastMeal->eaten_at));
        }

        if ($lastMeal && $minutesSinceLastMeal >= 300) { // 5 hours
            // Check spam limit: No meal inactivity reminder in the last 6 hours
            $recentMealReminder = Reminder::where('user_id', $user->id)
                ->where('type', 'meal_inactivity')
                ->where('triggered_at', '>=', $now->copy()->subHours(6))
                ->exists();

            if (! $recentMealReminder) {
                $triggered[] = $this->triggerReminder(
                    $user,
                    'meal_inactivity',
                    "Han pasado {$minutesSinceLastMeal} minutos desde tu última comida.",
                    $now,
                    $workoutToday,
                    $consumedCalorias,
                    $consumedProtein,
                    $consumedCarbs
                );
            }
        }

        // --- RULE 2: Low Protein (Worked out today, time > 16:00, protein < 60% of target) ---
        if ($workoutToday && $currentHour >= 16 && $consumedProtein < ($targetProtein * 0.6)) {
            // Check spam limit: No low protein reminder today
            $recentProteinReminder = Reminder::where('user_id', $user->id)
                ->where('type', 'low_protein')
                ->whereDate('triggered_at', $todayDateString)
                ->exists();

            if (! $recentProteinReminder) {
                $triggered[] = $this->triggerReminder(
                    $user,
                    'low_protein',
                    "Entrenaste hoy pero solo has consumido {$consumedProtein}g de proteína de tu meta de {$targetProtein}g.",
                    $now,
                    $workoutToday,
                    $consumedCalorias,
                    $consumedProtein,
                    $consumedCarbs
                );
            }
        }

        // --- RULE 3: Low Carbs (Time > 18:00, carbs < 50% of target) ---
        if ($currentHour >= 18 && $consumedCarbs < ($targetCarbs * 0.5)) {
            // Check spam limit: No low carbs reminder today
            $recentCarbsReminder = Reminder::where('user_id', $user->id)
                ->where('type', 'low_carbs')
                ->whereDate('triggered_at', $todayDateString)
                ->exists();

            if (! $recentCarbsReminder) {
                $triggered[] = $this->triggerReminder(
                    $user,
                    'low_carbs',
                    "Es tarde y solo has consumido {$consumedCarbs}g de carbohidratos de tu meta de {$targetCarbs}g.",
                    $now,
                    $workoutToday,
                    $consumedCalorias,
                    $consumedProtein,
                    $consumedCarbs
                );
            }
        }

        return $triggered;
    }

    /**
     * Create and persist a personalized reminder using Gemini.
     */
    protected function triggerReminder(
        User $user,
        string $type,
        string $reason,
        Carbon $now,
        ?Workout $workout,
        int $calorias,
        int $protein,
        int $carbs
    ): Reminder {
        $message = $this->generatePersonalizedMessage($user, $type, $reason, $workout, $calorias, $protein, $carbs);

        return Reminder::create([
            'user_id' => $user->id,
            'type' => $type,
            'message' => $message,
            'trigger_reason' => $reason,
            'triggered_at' => $now,
        ]);
    }

    /**
     * Generate an intelligent, personalized message using Gemini 1.5 Flash.
     */
    protected function generatePersonalizedMessage(
        User $user,
        string $type,
        string $reason,
        ?Workout $workout,
        int $calorias,
        int $protein,
        int $carbs
    ): string {
        $profile = $user->profile;
        $objetivo = $profile ? $profile->objetivo : 'bienestar';
        $workoutText = $workout ? 'Entrenamiento realizado hoy ('.implode(', ', $workout->muscular_groups).')' : 'Sin entrenamiento hoy';

        $prompt = <<<PROMPT
Eres un coach de rendimiento deportivo muy motivador y experto. El usuario ha activado una alerta de tipo "{$type}" por la siguiente razón: "{$reason}".

DATOS DEL USUARIO:
- Objetivo principal: {$objetivo}
- Consumido hoy: {$calorias} kcal (Proteínas: {$protein}g, Carbohidratos: {$carbs}g)
- Estado de ejercicio: {$workoutText}

INSTRUCCIÓN:
Escribe una recomendación en español corta, empática y sumamente motivadora de exactamente 1 oración animándolo a cumplir su meta nutricional específica. No saludes, no uses markdown ni negritas, responde directamente con la frase.
PROMPT;

        $message = $this->llm->text($prompt);

        if (empty($message)) {
            // High-quality fallback messages
            $message = match ($type) {
                'meal_inactivity' => '¡Llevas 5 horas sin comer! Tu cuerpo necesita nutrientes para tu meta de '.strtolower($objetivo).'. Considera un snack rápido.',
                'low_protein' => "Entrenaste hoy pero solo has consumido {$protein}g de proteína de tu meta de ".($user->protein_target ?? 150).'g. ¡Consume una fuente proteica ahora!',
                'low_carbs' => "Es tarde y solo has consumido {$carbs}g de carbohidratos de tu meta de ".($user->carbs_target ?? 200).'g. ¡Necesitas recargar glucógeno!',
                default => 'Recuerda mantener el ritmo y registrar tus metas de hoy para no perder consistencia.',
            };
        }

        return $message;
    }
}
