<?php

namespace App\Http\Controllers;

use App\Http\Requests\MealMacrosRequest;
use App\Http\Requests\MealStoreRequest;
use App\Models\Meal;
use App\Services\MealParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MealController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected MealParserService $service) {}

    /**
     * Display a listing of all meals.
     */
    public function index(Request $request): JsonResponse
    {
        $meals = $request->user()->meals()->with('items.food')->latest()->get();

        return response()->json([
            'meals' => $meals,
        ]);
    }

    /**
     * Display a summary of macros with dates and individual meals.
     */
    public function macros(Request $request): JsonResponse
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'required_with:start_date'],
        ]);

        $user = $request->user();

        // 1. Get targets
        $targets = [
            'calories' => (int) ($user->daily_calorie_target ?? 2000),
            'protein' => (int) ($user->protein_target ?? 150),
            'carbs' => (int) ($user->carbs_target ?? 250),
            'fat' => (int) ($user->fats_target ?? 70),
        ];

        // 2. Check if it's a range query or a single date query
        if ($request->has('start_date') && $request->has('end_date')) {
            $startDateStr = $request->input('start_date');
            $endDateStr = $request->input('end_date');

            try {
                $start = Carbon::parse($startDateStr)->startOfDay();
                $end = Carbon::parse($endDateStr)->endOfDay();
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => 'The start date or end date format is invalid.',
                    'errors' => [
                        'start_date' => ['The start date or end date is not a valid date.'],
                        'end_date' => ['The start date or end date is not a valid date.'],
                    ],
                ], 422);
            }

            if ($end->lessThan($start)) {
                return response()->json([
                    'message' => 'The end date must be a date after or equal to start date.',
                    'errors' => [
                        'end_date' => ['The end date must be a date after or equal to start date.'],
                    ],
                ], 422);
            }

            // Fetch meals in the range
            $meals = Meal::where('user_id', $user->id)
                ->whereBetween('eaten_at', [$start, $end])
                ->orderBy('eaten_at', 'asc')
                ->get();

            // Group meals by date
            $mealsByDate = $meals->groupBy(function ($meal) {
                return $meal->eaten_at->toDateString();
            });

            $days = [];
            $current = Carbon::parse($startDateStr);
            $endDate = Carbon::parse($endDateStr);

            // Generate an entry for every single date in the range, even if it has no meals
            while ($current->lessThanOrEqualTo($endDate)) {
                $dateStr = $current->toDateString();
                $dayMeals = $mealsByDate->get($dateStr, collect());

                $calories = 0;
                $protein = 0;
                $carbs = 0;
                $fat = 0;

                $simplifiedMeals = [];
                foreach ($dayMeals as $meal) {
                    $mMacros = $meal->macros;
                    $kcal = (int) ($mMacros['kcal'] ?? 0);
                    $p = (int) ($mMacros['P'] ?? 0);
                    $c = (int) ($mMacros['C'] ?? 0);
                    $g = (int) ($mMacros['G'] ?? 0);

                    $calories += $kcal;
                    $protein += $p;
                    $carbs += $c;
                    $fat += $g;

                    $simplifiedMeals[] = [
                        'id' => $meal->id,
                        'description' => $meal->description,
                        'hunger_level' => $meal->hunger_level,
                        'eaten_at' => $meal->eaten_at->toIso8601String(),
                        'macros' => [
                            'kcal' => $kcal,
                            'P' => $p,
                            'C' => $c,
                            'G' => $g,
                        ],
                    ];
                }

                $days[] = [
                    'date' => $dateStr,
                    'totals' => [
                        'calories' => $calories,
                        'protein' => $protein,
                        'carbs' => $carbs,
                        'fat' => $fat,
                    ],
                    'targets' => $targets,
                    'meals' => $simplifiedMeals,
                ];

                $current->addDay();
            }

            return response()->json([
                'start_date' => $startDateStr,
                'end_date' => $endDateStr,
                'days' => $days,
            ]);
        }

        // Single date mode (default to today if 'date' is not specified)
        $dateStr = $request->input('date', Carbon::today()->toDateString());
        try {
            $start = Carbon::parse($dateStr)->startOfDay();
            $end = Carbon::parse($dateStr)->endOfDay();
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'The date format is invalid.',
                'errors' => [
                    'date' => ['The date is not a valid date.'],
                ],
            ], 422);
        }

        $meals = Meal::where('user_id', $user->id)
            ->whereBetween('eaten_at', [$start, $end])
            ->orderBy('eaten_at', 'asc')
            ->get();

        $calories = 0;
        $protein = 0;
        $carbs = 0;
        $fat = 0;

        $simplifiedMeals = [];
        foreach ($meals as $meal) {
            $mMacros = $meal->macros;
            $kcal = (int) ($mMacros['kcal'] ?? 0);
            $p = (int) ($mMacros['P'] ?? 0);
            $c = (int) ($mMacros['C'] ?? 0);
            $g = (int) ($mMacros['G'] ?? 0);

            $calories += $kcal;
            $protein += $p;
            $carbs += $c;
            $fat += $g;

            $simplifiedMeals[] = [
                'id' => $meal->id,
                'description' => $meal->description,
                'hunger_level' => $meal->hunger_level,
                'eaten_at' => $meal->eaten_at->toIso8601String(),
                'macros' => [
                    'kcal' => $kcal,
                    'P' => $p,
                    'C' => $c,
                    'G' => $g,
                ],
            ];
        }

        return response()->json([
            'date' => $dateStr,
            'totals' => [
                'calories' => $calories,
                'protein' => $protein,
                'carbs' => $carbs,
                'fat' => $fat,
            ],
            'targets' => $targets,
            'meals' => $simplifiedMeals,
        ]);
    }

    /**
     * Store and parse a raw meal description or log manual recipe / items.
     */
    public function store(MealStoreRequest $request): JsonResponse
    {
        $user = $request->user();
        $hungerLevel = $request->input('hunger_level', 'media');
        $eatenAt = $request->eaten_at;
        $eatenAtCarbon = $eatenAt ? Carbon::parse($eatenAt) : Carbon::now();

        if ($request->filled('raw_description')) {
            $rawDescription = $request->raw_description;
            $meal = $this->service->parseAndSaveMeal($user, $rawDescription, $hungerLevel, $eatenAt);
        } elseif ($request->filled('recipe_id')) {
            $recipe = $user->recipes()->with('items.food')->findOrFail($request->input('recipe_id'));
            
            $scaleFactor = (float) $request->input('recipe_quantity', 1.0);

            $meal = \Illuminate\Support\Facades\DB::transaction(function () use ($recipe, $user, $hungerLevel, $eatenAtCarbon, $scaleFactor, $request) {
                $description = $request->input('description', 'Comió receta: ' . $recipe->name);
                
                $meal = Meal::create([
                    'user_id' => $user->id,
                    'description' => $description,
                    'macros' => ['P' => 0, 'C' => 0, 'G' => 0, 'kcal' => 0], // Placeholder, calculated below
                    'hunger_level' => $hungerLevel,
                    'eaten_at' => $eatenAtCarbon,
                ]);

                $totalP = 0;
                $totalC = 0;
                $totalG = 0;
                $totalKcal = 0;

                foreach ($recipe->items as $recipeItem) {
                    $food = $recipeItem->food;
                    $scaledGrams = $recipeItem->grams * $scaleFactor;

                    $scaledProtein = ($food->protein / 100) * $scaledGrams;
                    $scaledCarbs = ($food->carbs / 100) * $scaledGrams;
                    $scaledFats = ($food->fats / 100) * $scaledGrams;
                    $scaledKcal = ($food->calories / 100) * $scaledGrams;

                    \App\Models\MealItem::create([
                        'meal_id' => $meal->id,
                        'food_id' => $food->id,
                        'grams' => (float) $scaledGrams,
                        'calculated_protein' => (float) round($scaledProtein, 1),
                        'calculated_carbs' => (float) round($scaledCarbs, 1),
                        'calculated_fats' => (float) round($scaledFats, 1),
                        'calculated_kcal' => (int) round($scaledKcal),
                    ]);

                    $totalP += $scaledProtein;
                    $totalC += $scaledCarbs;
                    $totalG += $scaledFats;
                    $totalKcal += $scaledKcal;
                }

                $meal->update([
                    'macros' => [
                        'P' => (int) round($totalP),
                        'C' => (int) round($totalC),
                        'G' => (int) round($totalG),
                        'kcal' => (int) round($totalKcal),
                    ],
                ]);

                return $meal;
            });
        } else {
            // Manual items logging
            $meal = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $user, $hungerLevel, $eatenAtCarbon) {
                $description = $request->input('description', 'Comida registrada manualmente');
                
                $meal = Meal::create([
                    'user_id' => $user->id,
                    'description' => $description,
                    'macros' => ['P' => 0, 'C' => 0, 'G' => 0, 'kcal' => 0], // Placeholder, calculated below
                    'hunger_level' => $hungerLevel,
                    'eaten_at' => $eatenAtCarbon,
                ]);

                $totalP = 0;
                $totalC = 0;
                $totalG = 0;
                $totalKcal = 0;

                foreach ($request->input('items') as $item) {
                    $grams = (float) $item['grams'];

                    if (!empty($item['food_id'])) {
                        $food = \App\Models\Food::findOrFail($item['food_id']);
                        $scaledProtein = ($food->protein / 100) * $grams;
                        $scaledCarbs = ($food->carbs / 100) * $grams;
                        $scaledFats = ($food->fats / 100) * $grams;
                        $scaledKcal = ($food->calories / 100) * $grams;
                        
                        $foodId = $food->id;
                    } else {
                        // Custom manual food
                        $protein = (float) ($item['protein'] ?? 0);
                        $carbs = (float) ($item['carbs'] ?? 0);
                        $fat = (float) ($item['fat'] ?? 0);
                        $kcal = (int) ($item['kcal'] ?? 0);

                        $food = $this->service->resolveFood(
                            $item['name'],
                            $protein,
                            $carbs,
                            $fat,
                            $kcal,
                            $grams
                        );
                        $foodId = $food->id;

                        // Use custom macros for this portion
                        $scaledProtein = $protein;
                        $scaledCarbs = $carbs;
                        $scaledFats = $fat;
                        $scaledKcal = $kcal;
                    }

                    \App\Models\MealItem::create([
                        'meal_id' => $meal->id,
                        'food_id' => $foodId,
                        'grams' => $grams,
                        'calculated_protein' => (float) round($scaledProtein, 1),
                        'calculated_carbs' => (float) round($scaledCarbs, 1),
                        'calculated_fats' => (float) round($scaledFats, 1),
                        'calculated_kcal' => (int) round($scaledKcal),
                    ]);

                    $totalP += $scaledProtein;
                    $totalC += $scaledCarbs;
                    $totalG += $scaledFats;
                    $totalKcal += $scaledKcal;
                }

                $meal->update([
                    'macros' => [
                        'P' => (int) round($totalP),
                        'C' => (int) round($totalC),
                        'G' => (int) round($totalG),
                        'kcal' => (int) round($totalKcal),
                    ],
                ]);

                return $meal;
            });
        }

        // Load items relation to return complete parsed meal structure
        $meal->load('items.food');

        return response()->json([
            'message' => 'Meal logged successfully.',
            'meal' => $meal,
        ], 201);
    }
}
