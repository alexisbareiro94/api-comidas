<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FoodController;
use App\Http\Controllers\MealController;
use App\Http\Controllers\ProfileConfigController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\SleepController;
use App\Http\Controllers\WaterController;
use App\Http\Controllers\WeeklyAuditController;
use App\Http\Controllers\PantryController;
use App\Http\Controllers\WorkoutController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/assistant/recommend', [AssistantController::class, 'recommend'])
    ->middleware('auth:sanctum');

Route::post('/ask', [AssistantController::class, 'ask'])
    ->middleware('auth:sanctum');

Route::post('/meals', [MealController::class, 'store'])
    ->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/meals/macros', [MealController::class, 'macros']);
    Route::get('/meals', [MealController::class, 'index']);
    Route::get('/foods', [FoodController::class, 'index']);
    Route::get('/profile/config', [ProfileConfigController::class, 'index']);
    Route::put('/profile/config', [ProfileConfigController::class, 'update']);
    Route::post('/recipes/parse', [RecipeController::class, 'parseDescription']);
    Route::apiResource('recipes', RecipeController::class);
    Route::get('/assistant/pre-workout', [AssistantController::class, 'preWorkoutPlan']);
    Route::post('/sleep/start', [SleepController::class, 'startSleep']);
    Route::post('/sleep/end', [SleepController::class, 'endSleep']);
    Route::get('/sleep/history', [SleepController::class, 'history']);
    Route::post('/water', [WaterController::class, 'store']);
    Route::get('/water/history', [WaterController::class, 'history']);
    Route::delete('/water/{id}', [WaterController::class, 'destroy']);
    Route::get('/assistant/weekly-audit', WeeklyAuditController::class);
    Route::get('/assistant/fatigue-status', [AssistantController::class, 'fatigueStatus']);
    Route::get('/assistant/pantry-recipes', [AssistantController::class, 'pantryRecipes']);
    Route::apiResource('pantry', PantryController::class);
    Route::post('/pantry/consume-recipe', [PantryController::class, 'consumeRecipe']);
    Route::post('/pantry/save-recipe', [PantryController::class, 'saveRecipe']);
    Route::post('/workouts/start', [WorkoutController::class, 'startWorkout']);
    Route::post('/workouts/end', [WorkoutController::class, 'endWorkout']);
    Route::post('/workouts/skip', [WorkoutController::class, 'skipWorkout']);
});
