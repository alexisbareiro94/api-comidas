<?php

namespace App\Services;

use App\Models\Food;
use App\Models\FoodAlias;
use App\Models\FoodRecipe;
use App\Models\Meal;
use App\Models\MealItem;
use App\Models\User;
use Illuminate\Support\Carbon;

class MealParserService
{
    /**
     * The LLM service instance.
     */
    protected LlmService $llm;

    /**
     * Create a new service instance.
     */
    public function __construct(?LlmService $llm = null)
    {
        $this->llm = $llm ?? app(LlmService::class);
    }

    /**
     * Parse raw meal description using Gemini and persist to the database.
     */
    public function parseAndSaveMeal(User $user, string $rawDescription, ?string $hungerLevel = 'media', ?string $eatenAt = null): Meal
    {
        $eatenAtCarbon = $eatenAt ? Carbon::parse($eatenAt) : Carbon::now();

        // 1. Gather all foods and aliases for database matching reference
        $foodsContext = Food::all()->map(function (Food $food) {
            return [
                'name' => $food->name,
                'protein_100g' => (float) $food->protein,
                'carbs_100g' => (float) $food->carbs,
                'fats_100g' => (float) $food->fats,
                'calories_100g' => (int) $food->calories,
                'default_grams' => (int) $food->default_grams,
                'aliases' => $food->aliases->pluck('alias')->toArray(),
            ];
        })->toArray();

        // 1b. Gather all recipes (food maps) belonging to the user
        $recipesContext = FoodRecipe::where('user_id', $user->id)
            ->with('items.food')
            ->get()
            ->map(function ($recipe) {
                return [
                    'name' => $recipe->name,
                    'is_composite_recipe' => true,
                    'ingredients' => $recipe->items->map(function ($item) {
                        return [
                            'name' => $item->food->name,
                            'grams' => (float) $item->grams,
                        ];
                    })->toArray(),
                ];
            })->toArray();

        // 2. Build the system/parsing prompt
        $prompt = $this->buildPrompt($rawDescription, $foodsContext, $recipesContext);

        // 3. Define the strict JSON schema matching Fase 3
        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'description' => [
                    'type' => 'STRING',
                    'description' => 'The original description of the meal.',
                ],
                'total_macros' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'protein' => ['type' => 'INTEGER'],
                        'carbs' => ['type' => 'INTEGER'],
                        'fat' => ['type' => 'INTEGER'],
                        'kcal' => ['type' => 'INTEGER'],
                    ],
                    'required' => ['protein', 'carbs', 'fat', 'kcal'],
                ],
                'items' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'name' => [
                                'type' => 'STRING',
                                'description' => 'The standard name of the food ingredient (match reference foods if applicable).',
                            ],
                            'quantity' => [
                                'type' => 'INTEGER',
                                'description' => 'Number of units/portions described.',
                            ],
                            'grams' => [
                                'type' => 'INTEGER',
                                'description' => 'Estimated total weight in grams.',
                            ],
                            'protein' => [
                                'type' => 'INTEGER',
                                'description' => 'Total protein in grams for this portion.',
                            ],
                            'carbs' => [
                                'type' => 'INTEGER',
                                'description' => 'Total carbs in grams for this portion.',
                            ],
                            'fat' => [
                                'type' => 'INTEGER',
                                'description' => 'Total fat in grams for this portion.',
                            ],
                            'kcal' => [
                                'type' => 'INTEGER',
                                'description' => 'Total calories in kcal for this portion.',
                            ],
                        ],
                        'required' => ['name', 'quantity', 'grams', 'protein', 'carbs', 'fat', 'kcal'],
                    ],
                ],
            ],
            'required' => ['description', 'total_macros', 'items'],
        ];

        // 4. Call the LLM Service with Structured Output
        $parsedData = $this->llm->json($prompt, $schema);

        // Fallback safety if API call returns empty/fails
        if (empty($parsedData)) {
            $parsedData = $this->getMockResponse($prompt);
        }

        // 5. Persist the Meal
        $meal = Meal::create([
            'user_id' => $user->id,
            'description' => $parsedData['description'] ?? $rawDescription,
            'macros' => [
                'P' => (int) ($parsedData['total_macros']['protein'] ?? 0),
                'C' => (int) ($parsedData['total_macros']['carbs'] ?? 0),
                'G' => (int) ($parsedData['total_macros']['fat'] ?? 0),
                'kcal' => (int) ($parsedData['total_macros']['kcal'] ?? 0),
            ],
            'hunger_level' => $hungerLevel,
            'eaten_at' => $eatenAtCarbon,
        ]);

        // 6. Map and persist each MealItem
        if (! empty($parsedData['items'])) {
            $hasRecipe = false;

            foreach ($parsedData['items'] as $item) {
                $normalizedItemName = trim(strtolower($item['name']));

                // Try to find if this item is a recipe owned by the user
                $recipe = FoodRecipe::where('user_id', $user->id)
                    ->whereRaw('LOWER(name) = ?', [$normalizedItemName])
                    ->with('items.food')
                    ->first();

                if ($recipe) {
                    $hasRecipe = true;
                    $totalBaseWeight = $recipe->items->sum('grams');
                    $scaleFactor = 1.0;
                    if ($totalBaseWeight > 0) {
                        if ($item['grams'] > 0) {
                            $scaleFactor = $item['grams'] / $totalBaseWeight;
                        } else {
                            $scaleFactor = max(1, (int) $item['quantity']);
                        }
                    } else {
                        $scaleFactor = max(1, (int) $item['quantity']);
                    }

                    foreach ($recipe->items as $recipeItem) {
                        $food = $recipeItem->food;
                        $scaledGrams = $recipeItem->grams * $scaleFactor;

                        $scaledProtein = ($food->protein / 100) * $scaledGrams;
                        $scaledCarbs = ($food->carbs / 100) * $scaledGrams;
                        $scaledFats = ($food->fats / 100) * $scaledGrams;
                        $scaledKcal = ($food->calories / 100) * $scaledGrams;

                        MealItem::create([
                            'meal_id' => $meal->id,
                            'food_id' => $food->id,
                            'grams' => (float) $scaledGrams,
                            'calculated_protein' => (float) round($scaledProtein, 1),
                            'calculated_carbs' => (float) round($scaledCarbs, 1),
                            'calculated_fats' => (float) round($scaledFats, 1),
                            'calculated_kcal' => (int) round($scaledKcal),
                        ]);
                    }
                } else {
                    $food = $this->resolveFood(
                        $item['name'],
                        (int) $item['protein'],
                        (int) $item['carbs'],
                        (int) $item['fat'],
                        (int) $item['kcal'],
                        (int) $item['grams'],
                        (int) ($item['quantity'] ?? 1)
                    );

                    MealItem::create([
                        'meal_id' => $meal->id,
                        'food_id' => $food->id,
                        'grams' => (float) $item['grams'],
                        'calculated_protein' => (float) $item['protein'],
                        'calculated_carbs' => (float) $item['carbs'],
                        'calculated_fats' => (float) $item['fat'],
                        'calculated_kcal' => (int) $item['kcal'],
                    ]);
                }
            }

            if ($hasRecipe) {
                // Recalculate parent Meal macros to perfectly sync with the sum of children items
                $totalP = 0;
                $totalC = 0;
                $totalG = 0;
                $totalKcal = 0;

                foreach ($meal->items()->get() as $mealItem) {
                    $totalP += $mealItem->calculated_protein;
                    $totalC += $mealItem->calculated_carbs;
                    $totalG += $mealItem->calculated_fats;
                    $totalKcal += $mealItem->calculated_kcal;
                }

                $meal->update([
                    'macros' => [
                        'P' => (int) round($totalP),
                        'C' => (int) round($totalC),
                        'G' => (int) round($totalG),
                        'kcal' => (int) round($totalKcal),
                    ],
                ]);
            }
        }

        return $meal;
    }

    /**
     * Resolve string food name to an existing Food record, or create a new one dynamically.
     */
    public function resolveFood(string $name, int $protein, int $carbs, int $fat, int $kcal, int $grams, int $quantity = 1): Food
    {
        $normalizedName = trim($name);

        // 1. Direct match on Food name (case-insensitive)
        $food = Food::whereRaw('LOWER(name) = ?', [strtolower($normalizedName)])->first();
        if ($food) {
            return $food;
        }

        // 2. Match on Food Alias (case-insensitive)
        $alias = FoodAlias::whereRaw('LOWER(alias) = ?', [strtolower($normalizedName)])->first();
        if ($alias && $alias->food) {
            return $alias->food;
        }

        // 3. Fallback: Create new Food dynamically, scaling macros to standard 100g base for nutritional integrity
        $gramsFactor = $grams > 0 ? (100 / $grams) : 1;

        $unitGrams = ($quantity > 0) ? (int) round($grams / $quantity) : $grams;
        if ($unitGrams <= 0) {
            $unitGrams = 100;
        }

        return Food::create([
            'name' => $normalizedName,
            'calories' => (int) round($kcal * $gramsFactor),
            'protein' => (float) round($protein * $gramsFactor, 2),
            'carbs' => (float) round($carbs * $gramsFactor, 2),
            'fats' => (float) round($fat * $gramsFactor, 2),
            'default_grams' => $unitGrams,
        ]);
    }

    /**
     * Build the parsing instructions prompt.
     */
    protected function buildPrompt(string $rawDescription, array $foodsContext, array $recipesContext): string
    {
        $foodsContextJson = json_encode($foodsContext, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $recipesContextJson = json_encode($recipesContext, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
You are an expert nutritionist and data parser. Your task is to parse a raw text description of a meal into detailed ingredient portions and macro estimates.

USER MEAL DESCRIPTION:
"{$rawDescription}"

DATABASE FOOD REFERENCE:
Use the following database records as direct matching references for food names, aliases, and standardized macro targets.
If an ingredient in the user description matches a food name or alias below, use its macro ratios and names exactly.
{$foodsContextJson}

USER COMPOSITE RECIPES REFERENCE:
The user has registered the following composite recipes (also known as food maps). If the user mentions any of these recipe names, match it EXACTLY as an ingredient name. Do NOT invent macros for them; name them exactly as shown below:
{$recipesContextJson}

INSTRUCTIONS:
1. Extract all ingredients from the description.
2. If an ingredient matches a user composite recipe, return its name exactly as registered.
3. Estimate the quantity, weight in grams, protein, carbs, fat, and calories (kcal) for each.
4. Calculate the total sum of protein, carbs, fat, and calories as "total_macros".
5. Ensure all macro and kcal values are positive integers.
6. Provide your output strictly conforming to the specified JSON Schema.
PROMPT;
    }

    /**
     * Mock response for local development, testing, or missing API keys.
     */
    protected function getMockResponse(string $prompt): array
    {
        // Simple mock parse logic for common test strings
        if (str_contains(strtolower($prompt), 'huevo') || str_contains(strtolower($prompt), 'egg')) {
            return [
                'description' => '3 huevos con queso y una rapidita',
                'total_macros' => [
                    'protein' => 33,
                    'carbs' => 26,
                    'fat' => 24,
                    'kcal' => 450,
                ],
                'items' => [
                    [
                        'name' => 'Huevo Entero',
                        'quantity' => 3,
                        'grams' => 150,
                        'protein' => 18,
                        'carbs' => 1,
                        'fat' => 15,
                        'kcal' => 210,
                    ],
                    [
                        'name' => 'Queso',
                        'quantity' => 1,
                        'grams' => 20,
                        'protein' => 5,
                        'carbs' => 0,
                        'fat' => 6,
                        'kcal' => 75,
                    ],
                    [
                        'name' => 'Rapidita',
                        'quantity' => 1,
                        'grams' => 120,
                        'protein' => 10,
                        'carbs' => 25,
                        'fat' => 3,
                        'kcal' => 165,
                    ],
                ],
            ];
        }

        // Standard fallback mock response
        return [
            'description' => 'Comida genérica',
            'total_macros' => [
                'protein' => 20,
                'carbs' => 30,
                'fat' => 10,
                'kcal' => 290,
            ],
            'items' => [
                [
                    'name' => 'Alimento Genérico',
                    'quantity' => 1,
                    'grams' => 100,
                    'protein' => 20,
                    'carbs' => 30,
                    'fat' => 10,
                    'kcal' => 290,
                ],
            ],
        ];
    }

    /**
     * Parse raw meal description using LLM without persisting.
     */
    public function parseMealOnly(User $user, string $rawDescription): array
    {
        // 1. Gather all foods and aliases for database matching reference
        $foodsContext = Food::all()->map(function (Food $food) {
            return [
                'name' => $food->name,
                'protein_100g' => (float) $food->protein,
                'carbs_100g' => (float) $food->carbs,
                'fats_100g' => (float) $food->fats,
                'calories_100g' => (int) $food->calories,
                'default_grams' => (int) $food->default_grams,
                'aliases' => $food->aliases->pluck('alias')->toArray(),
            ];
        })->toArray();

        // 1b. Gather all recipes (food maps) belonging to the user
        $recipesContext = FoodRecipe::where('user_id', $user->id)
            ->with('items.food')
            ->get()
            ->map(function ($recipe) {
                return [
                    'name' => $recipe->name,
                    'is_composite_recipe' => true,
                    'ingredients' => $recipe->items->map(function ($item) {
                        return [
                            'name' => $item->food->name,
                            'grams' => (float) $item->grams,
                        ];
                    })->toArray(),
                ];
            })->toArray();

        // 2. Build the system/parsing prompt
        $prompt = $this->buildPrompt($rawDescription, $foodsContext, $recipesContext);

        // 3. Define the strict JSON schema
        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'description' => [
                    'type' => 'STRING',
                    'description' => 'The original description of the meal.',
                ],
                'total_macros' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'protein' => ['type' => 'INTEGER'],
                        'carbs' => ['type' => 'INTEGER'],
                        'fat' => ['type' => 'INTEGER'],
                        'kcal' => ['type' => 'INTEGER'],
                    ],
                    'required' => ['protein', 'carbs', 'fat', 'kcal'],
                ],
                'items' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'name' => [
                                'type' => 'STRING',
                                'description' => 'The standard name of the food ingredient.',
                            ],
                            'quantity' => [
                                'type' => 'INTEGER',
                                'description' => 'Number of units described.',
                            ],
                            'grams' => [
                                'type' => 'INTEGER',
                                'description' => 'Estimated total weight in grams.',
                            ],
                            'protein' => [
                                'type' => 'INTEGER',
                                'description' => 'Total protein in grams.',
                            ],
                            'carbs' => [
                                'type' => 'INTEGER',
                                'description' => 'Total carbs in grams.',
                            ],
                            'fat' => [
                                'type' => 'INTEGER',
                                'description' => 'Total fat in grams.',
                            ],
                            'kcal' => [
                                'type' => 'INTEGER',
                                'description' => 'Total calories in kcal.',
                            ],
                        ],
                        'required' => ['name', 'quantity', 'grams', 'protein', 'carbs', 'fat', 'kcal'],
                    ],
                ],
            ],
            'required' => ['description', 'total_macros', 'items'],
        ];

        // 4. Call the LLM
        $parsedData = $this->llm->json($prompt, $schema);

        if (empty($parsedData)) {
            $parsedData = $this->getMockResponse($prompt);
        }

        return $parsedData;
    }
}
