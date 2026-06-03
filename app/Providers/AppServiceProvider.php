<?php

namespace App\Providers;

use App\Models\Meal;
use App\Models\User;
use App\Models\WaterLog;
use App\Models\Workout;
use App\Observers\MealObserver;
use App\Observers\WaterLogObserver;
use App\Observers\WorkoutObserver;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Use persistent SQLite path in all environments except testing
        if (! app()->environment('testing')) {
            config(['database.connections.sqlite.database' => storage_path('app/database.sqlite')]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Meal::observe(MealObserver::class);
        Workout::observe(WorkoutObserver::class);
        WaterLog::observe(WaterLogObserver::class);

        // Auto-migrate database in NativePHP / production context (web requests)
        if (! app()->runningInConsole()) {
            try {
                $dbPath = config('database.connections.sqlite.database');
                if ($dbPath) {
                    if (! file_exists($dbPath)) {
                        $dir = dirname($dbPath);
                        if (! is_dir($dir)) {
                            mkdir($dir, 0755, true);
                        }
                        touch($dbPath);
                    }

                    Artisan::call('migrate', [
                        '--force' => true,
                    ]);

                    // Seed default local user if none exists
                    if (User::count() === 0) {
                        $user = User::create([
                            'id' => 1,
                            'name' => 'Atleta Antigravity',
                            'email' => 'local@fit.ai',
                            'password' => Hash::make('local-secret-pass-key-123'),
                            'weight_kg' => 75.0,
                            'height_cm' => 175.0,
                            'age' => 28,
                            'gender' => 'masculino',
                            'target' => 'mantenimiento',
                            'daily_calorie_target' => 2400,
                            'protein_target' => 150,
                            'carbs_target' => 280,
                            'fats_target' => 75,
                            'training_days' => ['Lunes', 'Miércoles', 'Viernes'],
                            'preferred_training_time' => '08:00',
                            'sleep_time' => '23:00',
                            'wake_time' => '07:00',
                        ]);

                        $user->profile()->create([
                            'peso_kg' => 75.0,
                            'altura_cm' => 175.0,
                            'objetivo' => 'mantenimiento',
                            'calorias_objetivo' => 2400,
                            'proteina_objetivo_g' => 150,
                            'grasas_objetivo_g' => 75,
                            'hora_dormir' => '23:00',
                            'hora_levantarse' => '07:00',
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Auto-migration or seeding failed: '.$e->getMessage());
            }
        }
    }
}
