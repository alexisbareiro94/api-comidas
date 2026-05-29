<?php

namespace App\Http\Controllers;

use App\Models\FoodRecipe;
use App\Models\FoodRecipeItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RecipeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $recipes = $request->user()->recipes()
            ->with('items.food')
            ->get();

        return response()->json($recipes);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($request->has('name')) {
            $request->merge([
                'name' => trim(strtolower($request->input('name'))),
            ]);
        }

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('food_recipes')->where(function ($query) use ($user) {
                    return $query->where('user_id', $user->id);
                }),
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.food_id' => ['nullable', 'integer', 'exists:foods,id'],
            'items.*.name' => ['required_without:items.*.food_id', 'nullable', 'string', 'max:255'],
            'items.*.grams' => ['required', 'numeric', 'min:0.1'],
            'items.*.protein' => ['nullable', 'numeric', 'min:0'],
            'items.*.carbs' => ['nullable', 'numeric', 'min:0'],
            'items.*.fat' => ['nullable', 'numeric', 'min:0'],
            'items.*.kcal' => ['nullable', 'integer', 'min:0'],
        ]);

        $recipe = DB::transaction(function () use ($request, $user) {
            $recipe = FoodRecipe::create([
                'user_id' => $user->id,
                'name' => trim(strtolower($request->input('name'))),
            ]);

            $mealParser = app(\App\Services\MealParserService::class);

            foreach ($request->input('items') as $item) {
                if (!empty($item['food_id'])) {
                    $foodId = $item['food_id'];
                } else {
                    $protein = (float) ($item['protein'] ?? 0);
                    $carbs = (float) ($item['carbs'] ?? 0);
                    $fat = (float) ($item['fat'] ?? 0);
                    $kcal = (int) ($item['kcal'] ?? 0);
                    $grams = (float) $item['grams'];

                    $food = $mealParser->resolveFood(
                        $item['name'],
                        $protein,
                        $carbs,
                        $fat,
                        $kcal,
                        $grams
                    );
                    $foodId = $food->id;
                }

                FoodRecipeItem::create([
                    'recipe_id' => $recipe->id,
                    'food_id' => $foodId,
                    'grams' => (float) $item['grams'],
                ]);
            }

            return $recipe;
        });

        return response()->json([
            'message' => 'Receta creada con éxito',
            'recipe' => $recipe->load('items.food'),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $recipe = $request->user()->recipes()
            ->with('items.food')
            ->findOrFail($id);

        return response()->json($recipe);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $recipe = $user->recipes()->findOrFail($id);

        if ($request->has('name')) {
            $request->merge([
                'name' => trim(strtolower($request->input('name'))),
            ]);
        }

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('food_recipes')->where(function ($query) use ($user) {
                    return $query->where('user_id', $user->id);
                })->ignore($recipe->id),
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.food_id' => ['nullable', 'integer', 'exists:foods,id'],
            'items.*.name' => ['required_without:items.*.food_id', 'nullable', 'string', 'max:255'],
            'items.*.grams' => ['required', 'numeric', 'min:0.1'],
            'items.*.protein' => ['nullable', 'numeric', 'min:0'],
            'items.*.carbs' => ['nullable', 'numeric', 'min:0'],
            'items.*.fat' => ['nullable', 'numeric', 'min:0'],
            'items.*.kcal' => ['nullable', 'integer', 'min:0'],
        ]);

        $updatedRecipe = DB::transaction(function () use ($request, $recipe) {
            $recipe->update([
                'name' => trim(strtolower($request->input('name'))),
            ]);

            // Sync recipe items: delete old ones and insert new ones
            $recipe->items()->delete();

            $mealParser = app(\App\Services\MealParserService::class);

            foreach ($request->input('items') as $item) {
                if (!empty($item['food_id'])) {
                    $foodId = $item['food_id'];
                } else {
                    $protein = (float) ($item['protein'] ?? 0);
                    $carbs = (float) ($item['carbs'] ?? 0);
                    $fat = (float) ($item['fat'] ?? 0);
                    $kcal = (int) ($item['kcal'] ?? 0);
                    $grams = (float) $item['grams'];

                    $food = $mealParser->resolveFood(
                        $item['name'],
                        $protein,
                        $carbs,
                        $fat,
                        $kcal,
                        $grams
                    );
                    $foodId = $food->id;
                }

                FoodRecipeItem::create([
                    'recipe_id' => $recipe->id,
                    'food_id' => $foodId,
                    'grams' => (float) $item['grams'],
                ]);
            }

            return $recipe;
        });

        return response()->json([
            'message' => 'Receta actualizada con éxito',
            'recipe' => $updatedRecipe->load('items.food'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $recipe = $request->user()->recipes()->findOrFail($id);
        $recipe->delete();

        return response()->json([
            'message' => 'Receta eliminada con éxito',
        ]);
    }

    /**
     * Parse a recipe or list of ingredients text into structured foods and macro estimates using Gemini.
     */
    public function parseDescription(Request $request): JsonResponse
    {
        $request->validate([
            'description' => ['required', 'string', 'min:3'],
        ]);

        $description = $request->input('description');
        $user = $request->user();

        // Gather existing foods for matching reference
        $foodsContext = \App\Models\Food::all()->map(function ($food) {
            return [
                'name' => $food->name,
                'protein_100g' => (float) $food->protein,
                'carbs_100g' => (float) $food->carbs,
                'fats_100g' => (float) $food->fats,
                'calories_100g' => (int) $food->calories,
            ];
        })->toArray();

        $foodsContextJson = json_encode($foodsContext, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $prompt = <<<PROMPT
You are an expert nutritionist and data parser. Your task is to parse a raw text description of a recipe or a list of ingredients into detailed ingredient portions and macro estimates.

USER RECIPE DESCRIPTION:
"{$description}"

DATABASE FOOD REFERENCE:
Use the following database records as direct matching references for food names.
If an ingredient in the user description matches a food name below, use its macro ratios and names exactly.
{$foodsContextJson}

INSTRUCTIONS:
1. Suggest a suitable, short, descriptive title/name for the recipe based on the description.
2. Extract all ingredients from the description.
3. Estimate the weight in grams, protein, carbs, fat, and calories (kcal) for each ingredient portion described.
4. Ensure all macro and kcal values are positive numbers.
5. Provide your output strictly conforming to the specified JSON Schema.
PROMPT;

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'name' => [
                    'type' => 'STRING',
                    'description' => 'Suggested short, descriptive name of the recipe.',
                ],
                'items' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'name' => [
                                'type' => 'STRING',
                                'description' => 'Standard name of the food ingredient.',
                            ],
                            'grams' => [
                                'type' => 'INTEGER',
                                'description' => 'Estimated weight in grams.',
                            ],
                            'protein' => [
                                'type' => 'NUMBER',
                                'description' => 'Estimated protein in grams for this portion.',
                            ],
                            'carbs' => [
                                'type' => 'NUMBER',
                                'description' => 'Estimated carbs in grams for this portion.',
                            ],
                            'fat' => [
                                'type' => 'NUMBER',
                                'description' => 'Estimated fat in grams for this portion.',
                            ],
                            'kcal' => [
                                'type' => 'INTEGER',
                                'description' => 'Estimated calories in kcal for this portion.',
                            ],
                        ],
                        'required' => ['name', 'grams', 'protein', 'carbs', 'fat', 'kcal'],
                    ],
                ],
            ],
            'required' => ['name', 'items'],
        ];

        $llm = app(\App\Services\LlmService::class);
        $parsedData = $llm->json($prompt, $schema);

        // Fallback safety if API call returns empty/fails
        if (empty($parsedData)) {
            $parsedData = [
                'name' => 'Receta Nueva',
                'items' => [
                    [
                        'name' => 'Ingrediente Genérico',
                        'grams' => 100,
                        'protein' => 10,
                        'carbs' => 10,
                        'fat' => 5,
                        'kcal' => 125,
                    ]
                ]
            ];
        }

        return response()->json($parsedData);
    }
}
