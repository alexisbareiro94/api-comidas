<?php

namespace App\Models;

use Database\Factories\ReminderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Native\Laravel\Facade\Notification;

#[Fillable(['user_id', 'type', 'message', 'trigger_reason', 'triggered_at'])]
class Reminder extends Model
{
    /** @use HasFactory<ReminderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'triggered_at' => 'datetime',
        ];
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::created(function (Reminder $reminder) {
            if (class_exists(Notification::class)) {
                $title = match ($reminder->type) {
                    'meal_inactivity' => 'Tiempo de Nutrirte 🍽️',
                    'low_protein' => 'Alerta de Proteína 🥩',
                    'low_carbs' => 'Alerta de Energía ⚡',
                    'hydration_inactivity' => '¡Mantente Hidratado! 💧',
                    'sleep_reminder' => 'Hora de Descansar 🌙',
                    default => 'Recordatorio Deportivo 🏆',
                };

                try {
                    Notification::title($title)
                        ->message($reminder->message)
                        ->show();
                } catch (\Throwable $e) {
                    Log::warning('NativePHP notification failed: '.$e->getMessage());
                }
            }
        });
    }

    /**
     * Get the user that owns the reminder.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
