<?php

namespace App\Providers;

use App\Models\Meal;
use App\Models\WaterLog;
use App\Models\Workout;
use App\Observers\MealObserver;
use App\Observers\WaterLogObserver;
use App\Observers\WorkoutObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Meal::observe(MealObserver::class);
        Workout::observe(WorkoutObserver::class);
        WaterLog::observe(WaterLogObserver::class);
    }
}
