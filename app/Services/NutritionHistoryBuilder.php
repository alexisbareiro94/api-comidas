<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\Meal;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Support\Carbon;

class NutritionHistoryBuilder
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
     * Build intelligent Spanish summaries for the past 3 days for a given user.
     *
     * @return array<int, array{date: string, summary: string}>
     */
    public function buildHistory(User $user, ?string $nowDateString = null): array
    {
        $now = $nowDateString ? Carbon::parse($nowDateString) : Carbon::now();

        $historyData = [];

        // Compile raw database records for the last 3 days
        for ($i = 3; $i >= 1; $i--) {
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

            $historyData[] = [
                'date' => $date,
                'target_calories' => (int) ($user->daily_calorie_target ?? 2000),
                'target_protein' => (int) ($user->protein_target ?? 150),
                'target_carbs' => (int) ($user->carbs_target ?? 200),
                'consumed_calories' => $log ? (int) $log->calories_consumed : 0,
                'consumed_protein' => $log ? (int) $log->protein_consumed : 0,
                'consumed_carbs' => $log ? (int) $log->carbs_consumed : 0,
                'consumed_fat' => $log ? (int) $log->fat_consumed : 0,
                'burned_calories' => $log ? (int) $log->calories_burned : 0,
                'water_ml' => $log ? (int) $log->water_ml : 0,
                'supplements' => $log ? ($log->supplements ?? []) : [],
                'meals' => $meals,
                'workouts' => $workouts,
            ];
        }

        // Call Gemini using structured output to summarize each day
        $prompt = $this->buildPrompt($historyData);
        $schema = [
            'type' => 'ARRAY',
            'items' => [
                'type' => 'OBJECT',
                'properties' => [
                    'date' => [
                        'type' => 'STRING',
                        'description' => 'The date of the summarized day.',
                    ],
                    'summary' => [
                        'type' => 'STRING',
                        'description' => 'An intelligent, brief Spanish summary (1-2 sentences) of the day\'s meals, workout, macro target status, and overall consistency.',
                    ],
                ],
                'required' => ['date', 'summary'],
            ],
        ];

        $summarized = $this->llm->json($prompt, $schema);

        if (empty($summarized)) {
            return $this->getMockSummaries($historyData);
        }

        return $summarized;
    }

    /**
     * Build the prompt for summarizing the 3-day history.
     */
    protected function buildPrompt(array $historyData): string
    {
        $dataJson = json_encode($historyData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
You are a expert clinical sports nutritionist. Your task is to review the user's daily eating logs, targets, workouts, and supplements for the past 3 days and generate an intelligent, concise Spanish summary for each day.

RAW HISTORY DATA:
{$dataJson}

INSTRUCTIONS:
1. For each day, analyze whether the user met their calorie/protein targets, did a workout, stayed hydrated, and took supplements.
2. Formulate a high-quality, brief 1-2 sentence Spanish summary of that specific day. Focus on targets, workouts, and consistency. E.g. "Día completado. Total: 160g Proteína, 220g Carbs. Objetivo cumplido. Entrenamiento: Piernas."
3. Your final output must strictly match the provided JSON schema (array of dates and summaries).
PROMPT;
    }

    /**
     * Generate high-quality mock summaries as fallback.
     */
    protected function getMockSummaries(array $historyData): array
    {
        $summaries = [];

        foreach ($historyData as $day) {
            $date = $day['date'];

            $workoutText = '';
            if (! empty($day['workouts'])) {
                $w = $day['workouts'][0];
                $groups = implode(', ', $w['groups'] ?? []);
                $workoutText = ' Entrenamiento: '.ucfirst($groups).' ('.$w['intensity'].').';
            } else {
                $workoutText = ' Sin entrenamiento registrado.';
            }

            $macroText = "Total: {$day['consumed_protein']}g Proteína, {$day['consumed_carbs']}g Carbs.";

            $statusText = '';
            if ($day['consumed_calories'] === 0) {
                $statusText = 'Día sin registros de alimentación.';
            } elseif ($day['consumed_calories'] >= $day['target_calories']) {
                $statusText = 'Objetivo calórico cumplido.';
            } else {
                $statusText = 'Déficit calórico de '.($day['target_calories'] - $day['consumed_calories']).' kcal.';
            }

            $summaries[] = [
                'date' => $date,
                'summary' => "Día completado. {$macroText} {$statusText}{$workoutText}",
            ];
        }

        return $summaries;
    }
}
