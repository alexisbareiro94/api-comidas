<?php

namespace App\Observers;

use App\Models\DailyLog;
use App\Models\Workout;
use Illuminate\Support\Carbon;
use Native\Laravel\Facade\Notification;

class WorkoutObserver
{
    /**
     * Handle the Workout "created" event.
     */
    public function created(Workout $workout): void
    {
        $this->recalculate($workout);
    }

    /**
     * Handle the Workout "updated" event.
     */
    public function updated(Workout $workout): void
    {
        $this->recalculate($workout);

        if ($workout->wasChanged('duration_minutes') && $workout->duration_minutes > 0 && ! $workout->skipped) {
            if (class_exists(Notification::class)) {
                try {
                    Notification::title('¡Entrenamiento Completado! 🏋️🔥')
                        ->message("Registrado: {$workout->duration_minutes} min de entrenamiento. ¡Gran trabajo hoy!")
                        ->show();
                } catch (\Throwable $e) {
                }
            }
        }

        if ($workout->wasChanged('date')) {
            $oldDate = $workout->getOriginal('date');
            if ($oldDate) {
                $oldDateString = Carbon::parse($oldDate)->toDateString();
                $this->recalculateForDate($workout->user_id, $oldDateString);
            }
        }
    }

    /**
     * Handle the Workout "deleted" event.
     */
    public function deleted(Workout $workout): void
    {
        $this->recalculate($workout);
    }

    /**
     * Recalculate daily burned calories for the given workout's date.
     */
    protected function recalculate(Workout $workout): void
    {
        if ($workout->date) {
            $date = Carbon::parse($workout->date)->toDateString();
            $this->recalculateForDate($workout->user_id, $date);
        }
    }

    /**
     * Recalculate daily burned calories for a specific user and date.
     */
    protected function recalculateForDate(int $userId, string $dateString): void
    {
        $workouts = Workout::where('user_id', $userId)
            ->whereDate('date', $dateString)
            ->get();

        $caloriesBurned = 0;

        foreach ($workouts as $w) {
            $intensity = strtolower($w->intensity);
            $factor = match ($intensity) {
                'baja' => 6,
                'media' => 9,
                'alta' => 12,
                default => 9,
            };
            $caloriesBurned += (int) ($w->duration_minutes * $factor);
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

        $log->calories_burned = $caloriesBurned;
        $log->save();
    }
}
