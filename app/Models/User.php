<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'weight_kg',
    'height_cm',
    'age',
    'gender',
    'target',
    'daily_calorie_target',
    'protein_target',
    'carbs_target',
    'fats_target',
    'training_days',
    'preferred_training_time',
    'regular_supplements',
    'sleep_time',
    'wake_time',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'weight_kg' => 'float',
            'height_cm' => 'float',
            'age' => 'integer',
            'daily_calorie_target' => 'integer',
            'protein_target' => 'integer',
            'carbs_target' => 'integer',
            'fats_target' => 'integer',
            'training_days' => 'array',
            'regular_supplements' => 'array',
        ];
    }

    /**
     * Get the profile associated with the user.
     *
     * @return HasOne<UserProfile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /**
     * Get the meals logged by the user.
     *
     * @return HasMany<Meal, $this>
     */
    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class);
    }

    /**
     * Get the workouts logged by the user.
     *
     * @return HasMany<Workout, $this>
     */
    public function workouts(): HasMany
    {
        return $this->hasMany(Workout::class);
    }

    /**
     * Get the daily logs logged by the user.
     *
     * @return HasMany<DailyLog, $this>
     */
    public function dailyLogs(): HasMany
    {
        return $this->hasMany(DailyLog::class);
    }

    /**
     * Get the allergies associated with the user.
     *
     * @return HasMany<UserAllergy, $this>
     */
    public function allergies(): HasMany
    {
        return $this->hasMany(UserAllergy::class);
    }

    /**
     * Get the disliked foods associated with the user.
     *
     * @return HasMany<UserDislikedFood, $this>
     */
    public function dislikedFoods(): HasMany
    {
        return $this->hasMany(UserDislikedFood::class);
    }

    /**
     * Get the reminders logged for the user.
     *
     * @return HasMany<Reminder, $this>
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    /**
     * Get the AI interactions for the user.
     *
     * @return HasMany<AiInteraction, $this>
     */
    public function aiInteractions(): HasMany
    {
        return $this->hasMany(AiInteraction::class);
    }

    /**
     * Get the recipes created by the user.
     *
     * @return HasMany<FoodRecipe, $this>
     */
    public function recipes(): HasMany
    {
        return $this->hasMany(FoodRecipe::class);
    }

    /**
     * Get the sleep logs registered by the user.
     *
     * @return HasMany<SleepLog, $this>
     */
    public function sleepLogs(): HasMany
    {
        return $this->hasMany(SleepLog::class);
    }

    /**
     * Get the water logs registered by the user.
     *
     * @return HasMany<WaterLog, $this>
     */
    public function waterLogs(): HasMany
    {
        return $this->hasMany(WaterLog::class);
    }

    /**
     * Get the pantry items registered by the user.
     *
     * @return HasMany<PantryItem, $this>
     */
    public function pantryItems(): HasMany
    {
        return $this->hasMany(PantryItem::class);
    }
}
