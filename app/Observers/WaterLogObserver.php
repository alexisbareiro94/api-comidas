<?php

namespace App\Observers;

use App\Models\DailyLog;
use App\Models\WaterLog;
use Illuminate\Support\Carbon;
use Native\Laravel\Facade\Notification;

class WaterLogObserver
{
    /**
     * Handle the WaterLog "created" event.
     */
    public function created(WaterLog $waterLog): void
    {
        $this->recalculate($waterLog);

        if (class_exists(Notification::class)) {
            try {
                Notification::title('Hidratación Registrada 💧')
                    ->message("Has registrado {$waterLog->amount_ml}ml de agua. ¡Buen trabajo manteniéndote hidratado!")
                    ->show();
            } catch (\Throwable $e) {
            }
        }
    }

    /**
     * Handle the WaterLog "updated" event.
     */
    public function updated(WaterLog $waterLog): void
    {
        $this->recalculate($waterLog);

        if ($waterLog->wasChanged('date')) {
            $oldDate = $waterLog->getOriginal('date');
            if ($oldDate) {
                $oldDateString = Carbon::parse($oldDate)->toDateString();
                $this->recalculateForDate($waterLog->user_id, $oldDateString);
            }
        }
    }

    /**
     * Handle the WaterLog "deleted" event.
     */
    public function deleted(WaterLog $waterLog): void
    {
        $this->recalculate($waterLog);
    }

    /**
     * Recalculate daily water aggregate for the given log's date.
     */
    protected function recalculate(WaterLog $waterLog): void
    {
        if ($waterLog->date) {
            $date = Carbon::parse($waterLog->date)->toDateString();
            $this->recalculateForDate($waterLog->user_id, $date);
        }
    }

    /**
     * Recalculate daily water aggregate for a specific user and date.
     */
    protected function recalculateForDate(int $userId, string $dateString): void
    {
        // 1. Calculate sum of amount_ml for that date
        $totalWater = WaterLog::where('user_id', $userId)
            ->whereDate('date', $dateString)
            ->sum('amount_ml');

        // 2. Identify the latest logged_at timestamp for that date
        $lastDrinkAt = WaterLog::where('user_id', $userId)
            ->whereDate('date', $dateString)
            ->latest('logged_at')
            ->value('logged_at');

        // 3. Find or create the DailyLog for today
        $log = DailyLog::where('user_id', $userId)
            ->whereDate('date', $dateString)
            ->first();

        if (! $log) {
            $log = new DailyLog;
            $log->user_id = $userId;
            $log->date = $dateString;
            $log->supplements = [];
        }

        $log->water_ml = (int) $totalWater;
        $log->last_drink_at = $lastDrinkAt ? Carbon::parse($lastDrinkAt) : null;
        $log->save();
    }
}
