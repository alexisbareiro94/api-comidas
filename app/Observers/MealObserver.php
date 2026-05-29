<?php

namespace App\Observers;

use App\Models\DailyLog;
use App\Models\Meal;
use Illuminate\Support\Carbon;

class MealObserver
{
    /**
     * Handle the Meal "created" event.
     */
    public function created(Meal $meal): void
    {
        $this->recalculate($meal);
    }

    /**
     * Handle the Meal "updated" event.
     */
    public function updated(Meal $meal): void
    {
        $this->recalculate($meal);

        if ($meal->wasChanged('eaten_at')) {
            $oldEatenAt = $meal->getOriginal('eaten_at');
            if ($oldEatenAt) {
                $oldDate = Carbon::parse($oldEatenAt)->toDateString();
                $this->recalculateForDate($meal->user_id, $oldDate);
            }
        }
    }

    /**
     * Handle the Meal "deleted" event.
     */
    public function deleted(Meal $meal): void
    {
        $this->recalculate($meal);
    }

    /**
     * Recalculate daily log values for the given meal's date.
     */
    protected function recalculate(Meal $meal): void
    {
        if ($meal->eaten_at) {
            $date = Carbon::parse($meal->eaten_at)->toDateString();
            $this->recalculateForDate($meal->user_id, $date);
        }
    }

    /**
     * Recalculate daily log values for a specific user and date.
     */
    protected function recalculateForDate(int $userId, string $dateString): void
    {
        $meals = Meal::where('user_id', $userId)
            ->whereDate('eaten_at', $dateString)
            ->get();

        $calories = 0;
        $protein = 0;
        $carbs = 0;
        $fat = 0;

        foreach ($meals as $m) {
            $macros = $m->macros;
            $calories += (int) ($macros['kcal'] ?? 0);
            $protein += (int) ($macros['P'] ?? 0);
            $carbs += (int) ($macros['C'] ?? 0);
            $fat += (int) ($macros['G'] ?? 0);
        }

        $log = DailyLog::where('user_id', $userId)
            ->whereDate('date', $dateString)
            ->first();

        if (! $log) {
            $log = new DailyLog;
            $log->user_id = $userId;
            $log->date = $dateString;
            $log->water_ml = 0;
            $log->supplements = [];
        }

        $log->calories_consumed = $calories;
        $log->protein_consumed = $protein;
        $log->carbs_consumed = $carbs;
        $log->fat_consumed = $fat;
        $log->save();
    }
}
