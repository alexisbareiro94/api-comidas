<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\Meal;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Support\Carbon;

class NutritionContextBuilder
{
    /**
     * Create a new service instance.
     */
    public function __construct(protected NutritionHistoryBuilder $historyBuilder) {}

    /**
     * Build the fully unified contextual array for AI assistant consumption.
     *
     * @return array{
     *     history: array<int, array{date: string, summary: string}>,
     *     today: array<string, mixed>,
     *     current_status: array<string, mixed>,
     *     restrictions: array<string, array<int, string>>
     * }
     */
    public function buildContext(User $user, string $hungerLevel = 'media', ?string $nowString = null): array
    {
        $now = $nowString ? Carbon::parse($nowString) : Carbon::now();
        $todayDateString = $now->toDateString();

        // 1. Compile 3-Day History summaries using NutritionHistoryBuilder
        $history = $this->historyBuilder->buildHistory($user, $todayDateString);

        // 2. Compile Today's targets & actual intakes
        $log = DailyLog::where('user_id', $user->id)
            ->whereDate('date', $todayDateString)
            ->first();

        $today = [
            'targets' => [
                'calories' => (int) ($user->daily_calorie_target ?? 2000),
                'protein' => (int) ($user->protein_target ?? 150),
                'carbs' => (int) ($user->carbs_target ?? 200),
                'fat' => (int) ($user->fats_target ?? (($user->daily_calorie_target - ($user->protein_target * 4) - ($user->carbs_target * 4)) / 9)),
            ],
            'consumed' => [
                'calories' => $log ? (int) $log->calories_consumed : 0,
                'protein' => $log ? (int) $log->protein_consumed : 0,
                'carbs' => $log ? (int) $log->carbs_consumed : 0,
                'fat' => $log ? (int) $log->fat_consumed : 0,
            ],
            'burned_calories' => $log ? (int) $log->calories_burned : 0,
            'water_ml' => $log ? (int) $log->water_ml : 0,
            'supplements' => $log ? ($log->supplements ?? []) : [],
        ];

        // 3. Compile Current Active Status
        $lastMeal = Meal::where('user_id', $user->id)
            ->latest('eaten_at')
            ->first();

        $minutesSinceLastMeal = null;
        if ($lastMeal) {
            $minutesSinceLastMeal = abs((int) $now->diffInMinutes($lastMeal->eaten_at));
        }

        $workoutToday = Workout::where('user_id', $user->id)
            ->whereDate('date', $todayDateString)
            ->first();

        $currentStatus = [
            'time_of_day' => $now->format('H:i'),
            'hunger_level' => $hungerLevel,
            'minutes_since_last_meal' => $minutesSinceLastMeal,
            'workout_today' => $workoutToday ? [
                'duration_minutes' => (int) $workoutToday->duration_minutes,
                'intensity' => $workoutToday->intensity,
                'muscular_groups' => $workoutToday->muscular_groups,
            ] : null,
            'sleep_status' => $this->buildSleepStatus($user),
        ];

        // 4. Compile User Restrictions & Allergies
        $allergies = $user->allergies->pluck('name')->toArray();
        $dislikedFoods = $user->dislikedFoods->map(function ($df) {
            return $df->food ? $df->food->name : '';
        })->filter()->values()->toArray();

        $restrictions = [
            'allergies' => $allergies,
            'disliked_foods' => $dislikedFoods,
        ];

        return [
            'user_profile' => [
                'age' => $user->age ? (int) $user->age : null,
                'gender' => $user->gender,
                'weight_kg' => $user->weight_kg ? (float) $user->weight_kg : null,
                'height_cm' => $user->height_cm ? (float) $user->height_cm : null,
                'target' => $user->target,
                'regular_supplements' => $user->regular_supplements ?? [],
            ],
            'history' => $history,
            'today' => $today,
            'current_status' => $currentStatus,
            'restrictions' => $restrictions,
        ];
    }

    /**
     * Build the sleep status context including fatigue state.
     *
     * @return array<string, mixed>
     */
    public function buildSleepStatus(User $user): array
    {
        // Sleep window details
        $sleepTime = $user->sleep_time ?? '23:00';
        $wakeTime = $user->wake_time ?? '07:00';
        [$sleepHour, $sleepMin] = explode(':', $sleepTime);
        [$wakeHour, $wakeMin] = explode(':', $wakeTime);

        $sleepC = Carbon::today()->setTime((int) $sleepHour, (int) $sleepMin);
        $wakeC = Carbon::today()->setTime((int) $wakeHour, (int) $wakeMin);
        if ($sleepC->greaterThan($wakeC)) {
            $wakeC->addDay();
        }
        $targetHours = round($sleepC->diffInMinutes($wakeC) / 60, 1);

        // Fetch last 3 completed sleep logs for sleep debt analysis
        $recentSleeps = $user->sleepLogs()
            ->whereNotNull('woke_up_at')
            ->orderBy('date', 'desc')
            ->limit(3)
            ->get();

        $actualHoursLastNight = null;
        $qualityLastNight = null;
        $sleepDebtAccumulated3d = 0.0;
        $fatigueState = 'bajo';
        $qualityRating = null;

        if ($recentSleeps->isNotEmpty()) {
            $lastNight = $recentSleeps->first();
            $actualHoursLastNight = round($lastNight->duration_minutes / 60, 1);
            $qualityLastNight = $lastNight->quality;

            $totalDebt = 0.0;
            $totalQualityScore = 0;
            $qualityMap = ['mala' => 1, 'regular' => 2, 'buena' => 3, 'excelente' => 4];

            foreach ($recentSleeps as $log) {
                $hours = $log->duration_minutes / 60;
                $debt = max(0, $targetHours - $hours);
                $totalDebt += $debt;

                $qStr = strtolower($log->quality ?? 'regular');
                $totalQualityScore += $qualityMap[$qStr] ?? 2;
            }

            $sleepDebtAccumulated3d = round($totalDebt, 1);
            $avgDebt = $totalDebt / $recentSleeps->count();

            if ($avgDebt > 1.5) {
                $fatigueState = 'alto';
            } elseif ($avgDebt > 0.75) {
                $fatigueState = 'medio';
            }

            $avgQuality = $totalQualityScore / $recentSleeps->count();
            $qualityRating = 'regular';
            if ($avgQuality >= 3.5) {
                $qualityRating = 'excelente';
            } elseif ($avgQuality >= 2.5) {
                $qualityRating = 'buena';
            } elseif ($avgQuality < 1.5) {
                $qualityRating = 'mala';
            }
        }

        return [
            'sleep_time' => $sleepTime,
            'wake_time' => $wakeTime,
            'target_hours' => $targetHours,
            'hours_slept_last_night' => $actualHoursLastNight,
            'quality_last_night' => $qualityLastNight,
            'sleep_debt_accumulated_3d' => $sleepDebtAccumulated3d,
            'sleep_quality_rating' => $qualityRating,
            'fatigue_state' => $fatigueState,
        ];
    }
}
