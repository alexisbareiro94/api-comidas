<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FoodController;
use App\Http\Controllers\MealController;
use App\Http\Controllers\PantryController;
use App\Http\Controllers\ProfileConfigController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\SleepController;
use App\Http\Controllers\WaterController;
use App\Http\Controllers\WeeklyAuditController;
use App\Http\Controllers\WorkoutController;
use Illuminate\Support\Facades\Route;

// Redirect root to dashboard
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Main Dashboard Web Page
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Auth Bypasses (Auto-login makes auth screens unnecessary)
Route::get('/login', fn () => redirect()->route('dashboard'))->name('login');
Route::get('/register', fn () => redirect()->route('dashboard'))->name('register');
Route::post('/login', fn () => redirect()->route('dashboard'));
Route::post('/register', fn () => redirect()->route('dashboard'));
Route::post('/logout', fn () => redirect()->route('dashboard'))->name('logout');

// Nutrition Web Module (Meals & Water)
Route::prefix('meals')->name('meals.')->group(function () {
    Route::get('/', [MealController::class, 'index'])->name('index');
    Route::get('/create', [MealController::class, 'create'])->name('create');
    Route::post('/', [MealController::class, 'store'])->name('store');
    Route::get('/macros', [MealController::class, 'macros'])->name('macros');
});

Route::prefix('water')->name('water.')->group(function () {
    Route::get('/', [WaterController::class, 'index'])->name('index');
    Route::post('/', [WaterController::class, 'store'])->name('store');
    Route::get('/history', [WaterController::class, 'history'])->name('history');
    Route::delete('/{id}', [WaterController::class, 'destroy'])->name('destroy');
});

// Sleep Web Module
Route::prefix('sleep')->name('sleep.')->group(function () {
    Route::get('/', [SleepController::class, 'index'])->name('index');
    Route::post('/start', [SleepController::class, 'startSleep'])->name('start');
    Route::post('/end', [SleepController::class, 'endSleep'])->name('end');
    Route::get('/history', [SleepController::class, 'history'])->name('history');
});

// Workout Web Module
Route::prefix('workouts')->name('workouts.')->group(function () {
    Route::get('/', [WorkoutController::class, 'index'])->name('index');
    Route::post('/start', [WorkoutController::class, 'startWorkout'])->name('start');
    Route::post('/end', [WorkoutController::class, 'endWorkout'])->name('end');
    Route::post('/skip', [WorkoutController::class, 'skipWorkout'])->name('skip');
});

// Pantry Web Module
Route::prefix('pantry')->name('pantry.')->group(function () {
    Route::get('/', [PantryController::class, 'index'])->name('index');
    Route::post('/', [PantryController::class, 'store'])->name('store');
    Route::post('/consume-recipe', [PantryController::class, 'consumeRecipe'])->name('consume-recipe');
    Route::post('/save-recipe', [PantryController::class, 'saveRecipe'])->name('save-recipe');
    Route::get('/{pantry}', [PantryController::class, 'show'])->name('show');
    Route::put('/{pantry}', [PantryController::class, 'update'])->name('update');
    Route::delete('/{pantry}', [PantryController::class, 'destroy'])->name('destroy');
});

// Profile Web Configuration Module
Route::prefix('profile')->name('profile.')->group(function () {
    Route::get('/config', [ProfileConfigController::class, 'index'])->name('config');
    Route::put('/config', [ProfileConfigController::class, 'update'])->name('config.update');
});

// Assistant IA Web Module
Route::prefix('assistant')->name('assistant.')->group(function () {
    Route::get('/chat', [AssistantController::class, 'chat'])->name('chat');
    Route::post('/recommend', [AssistantController::class, 'recommend'])->name('recommend');
    Route::get('/pre-workout', [AssistantController::class, 'preWorkoutPlan'])->name('pre-workout');
    Route::get('/weekly-audit', WeeklyAuditController::class)->name('weekly-audit');
    Route::get('/fatigue-status', [AssistantController::class, 'fatigueStatus'])->name('fatigue-status');
    Route::get('/pantry-recipes', [AssistantController::class, 'pantryRecipes'])->name('pantry-recipes');
});

Route::post('/ask', [AssistantController::class, 'ask'])->name('ask');
Route::get('/foods', [FoodController::class, 'index'])->name('foods.index');
Route::post('/recipes/parse', [RecipeController::class, 'parseDescription'])->name('recipes.parse');
Route::resource('recipes', RecipeController::class);
