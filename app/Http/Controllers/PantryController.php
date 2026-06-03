<?php

namespace App\Http\Controllers;

use App\Models\Food;
use App\Models\FoodAlias;
use App\Models\FoodRecipe;
use App\Models\FoodRecipeItem;
use App\Models\Meal;
use App\Models\PantryItem;
use App\Services\NutritionalAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PantryController extends Controller
{
    /**
     * Display a listing of the user's pantry items.
     */
    public function index(Request $request): JsonResponse|View
    {
        $user = $request->user();
        $items = $user->pantryItems()
            ->orderBy('name')
            ->get();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json($items);
        }

        // Fetch suggested recipes from current stock using NutritionalAssistantService
        $recipeSuggestions = [];
        try {
            $recipeSuggestions = app(NutritionalAssistantService::class)->getPantryRecipes($user);
            $recipeSuggestions = $recipeSuggestions['recetas'] ?? [];
        } catch (\Throwable $e) {
            $recipeSuggestions = [];
        }

        return view('pantry.index', compact('items', 'recipeSuggestions'));
    }

    /**
     * Store a newly created pantry item, or accumulate if it already exists.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'grams' => ['nullable', 'integer', 'min:1'],
            'quantity' => ['nullable', 'numeric', 'min:0.01'],
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Error de validación',
                    'errors' => $validator->errors(),
                ], 422);
            }
            $validated = $validator->validated();
        } else {
            $validated = $request->validate($rules);
        }

        $name = trim(strtolower($request->input('name')));
        $grams = $request->input('grams') ? (int) $request->input('grams') : null;
        $quantity = $request->input('quantity') ? (float) $request->input('quantity') : null;

        // Check if item already exists in user's pantry
        $existingItem = $user->pantryItems()
            ->where('name', $name)
            ->first();

        if ($existingItem) {
            // Accumulate grams and quantity
            if ($grams !== null) {
                $existingItem->grams = ($existingItem->grams ?? 0) + $grams;
            }
            if ($quantity !== null) {
                $existingItem->quantity = ($existingItem->quantity ?? 0) + $quantity;
            }
            $existingItem->save();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Ingrediente acumulado con éxito en tu alacena',
                    'item' => $existingItem,
                ], 200);
            }

            return redirect()->route('pantry.index')
                ->with('success', '¡Ingrediente acumulado con éxito! 🥫');
        }

        // Create new item
        $item = PantryItem::create([
            'user_id' => $user->id,
            'name' => $name,
            'grams' => $grams,
            'quantity' => $quantity,
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Ingrediente agregado con éxito a tu alacena',
                'item' => $item,
            ], 201);
        }

        return redirect()->route('pantry.index')
            ->with('success', '¡Ingrediente agregado con éxito a tu alacena! 🥬');
    }

    /**
     * Update the specified pantry item.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $item = $user->pantryItems()->findOrFail($id);

        $rules = [
            'name' => ['nullable', 'string', 'max:255'],
            'grams' => ['nullable', 'integer', 'min:0'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Error de validación',
                    'errors' => $validator->errors(),
                ], 422);
            }
            $validated = $validator->validated();
        } else {
            $validated = $request->validate($rules);
        }

        $name = $request->has('name') ? trim(strtolower($request->input('name'))) : $item->name;
        $grams = $request->has('grams') ? ($request->input('grams') !== null ? (int) $request->input('grams') : null) : $item->grams;
        $quantity = $request->has('quantity') ? ($request->input('quantity') !== null ? (float) $request->input('quantity') : null) : $item->quantity;

        // Premium feature: If both stock indicators are zero or null, clean it up!
        if (($grams === null || $grams <= 0) && ($quantity === null || $quantity <= 0)) {
            $item->delete();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Ingrediente eliminado por quedar sin existencias',
                    'deleted' => true,
                ]);
            }

            return redirect()->route('pantry.index')
                ->with('success', 'Ingrediente eliminado por quedar sin existencias.');
        }

        $item->update([
            'name' => $name,
            'grams' => $grams,
            'quantity' => $quantity,
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Ingrediente actualizado con éxito',
                'item' => $item,
            ]);
        }

        return redirect()->route('pantry.index')
            ->with('success', '¡Ingrediente actualizado con éxito! ✏️');
    }

    /**
     * Remove the specified pantry item.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $item = $user->pantryItems()->findOrFail($id);
        $item->delete();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Ingrediente eliminado de tu alacena con éxito',
            ]);
        }

        return redirect()->route('pantry.index')
            ->with('success', 'Ingrediente eliminado de tu alacena con éxito.');
    }

    /**
     * Consume a recommended recipe, depleting virtual fridge stock and logging a meal.
     */
    public function consumeRecipe(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'nombre_receta' => ['required', 'string', 'max:255'],
            'ingredientes_alacena_usados' => ['required', 'array', 'min:1'],
            'ingredientes_alacena_usados.*.nombre' => ['required', 'string'],
            'ingredientes_alacena_usados.*.gramos' => ['nullable', 'integer', 'min:0'],
            'ingredientes_alacena_usados.*.cantidad' => ['nullable', 'numeric', 'min:0'],
            'macros_estimados' => ['required', 'array'],
            'macros_estimados.kcal' => ['required', 'integer', 'min:0'],
            'macros_estimados.P' => ['required', 'integer', 'min:0'],
            'macros_estimados.C' => ['required', 'integer', 'min:0'],
            'macros_estimados.G' => ['required', 'integer', 'min:0'],
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Error de validación',
                    'errors' => $validator->errors(),
                ], 422);
            }
            $validated = $validator->validated();
        } else {
            $validated = $request->validate($rules);
        }

        $meal = DB::transaction(function () use ($request, $user) {
            // 1. Deplete pantry items
            foreach ($request->input('ingredientes_alacena_usados') as $ing) {
                $name = trim(strtolower($ing['nombre']));
                $pantryItem = $user->pantryItems()
                    ->where('name', $name)
                    ->first();

                if ($pantryItem) {
                    $deductGrams = isset($ing['gramos']) ? (int) $ing['gramos'] : 0;
                    $deductQty = isset($ing['cantidad']) ? (float) $ing['cantidad'] : 0.0;

                    if ($pantryItem->grams !== null && $deductGrams > 0) {
                        $pantryItem->grams = max(0, $pantryItem->grams - $deductGrams);
                    }
                    if ($pantryItem->quantity !== null && $deductQty > 0) {
                        $pantryItem->quantity = max(0.0, $pantryItem->quantity - $deductQty);
                    }

                    // If depleted, delete it
                    if (($pantryItem->grams === null || $pantryItem->grams <= 0)
                        && ($pantryItem->quantity === null || $pantryItem->quantity <= 0.0)) {
                        $pantryItem->delete();
                    } else {
                        $pantryItem->save();
                    }
                }
            }

            // 2. Log a new Meal
            $macros = $request->input('macros_estimados');
            $meal = Meal::create([
                'user_id' => $user->id,
                'description' => 'Consumió receta de alacena: '.$request->input('nombre_receta'),
                'macros' => [
                    'P' => (int) $macros['P'],
                    'C' => (int) $macros['C'],
                    'G' => (int) $macros['G'],
                    'kcal' => (int) $macros['kcal'],
                ],
                'hunger_level' => 'media',
                'eaten_at' => Carbon::now(),
            ]);

            return $meal;
        });

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => '¡Buen provecho! Receta consumida, alacena actualizada y comida registrada.',
                'meal' => $meal,
            ], 201);
        }

        return redirect()->route('meals.index')
            ->with('success', '¡Buen provecho! Receta consumida, alacena de alimentos actualizada y comida registrada. 🍽️❤️');
    }

    /**
     * Save the recommended recipe as a private compound recipe.
     */
    public function saveRecipe(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'nombre_receta' => ['required', 'string', 'max:255'],
            'ingredientes_alacena_usados' => ['required', 'array', 'min:1'],
            'ingredientes_alacena_usados.*.nombre' => ['required', 'string'],
            'ingredientes_alacena_usados.*.gramos' => ['required', 'numeric', 'min:0.1'],
            'ingredientes_alacena_usados.*.macros_estimados' => ['required', 'array'],
            'ingredientes_alacena_usados.*.macros_estimados.kcal' => ['required', 'integer', 'min:0'],
            'ingredientes_alacena_usados.*.macros_estimados.P' => ['required', 'integer', 'min:0'],
            'ingredientes_alacena_usados.*.macros_estimados.C' => ['required', 'integer', 'min:0'],
            'ingredientes_alacena_usados.*.macros_estimados.G' => ['required', 'integer', 'min:0'],
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Error de validación',
                    'errors' => $validator->errors(),
                ], 422);
            }
            $validated = $validator->validated();
        } else {
            $validated = $request->validate($rules);
        }

        $recipeName = trim(strtolower($request->input('nombre_receta')));

        $existingRecipe = $user->recipes()
            ->where('name', $recipeName)
            ->exists();

        if ($existingRecipe) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Ya tienes una receta guardada con el nombre: '.$recipeName,
                ], 400);
            }

            return redirect()->route('pantry.index')
                ->with('error', 'Ya tienes una receta guardada con el nombre: '.$recipeName);
        }

        $recipe = DB::transaction(function () use ($request, $user, $recipeName) {
            $recipe = FoodRecipe::create([
                'user_id' => $user->id,
                'name' => $recipeName,
            ]);

            foreach ($request->input('ingredientes_alacena_usados') as $ing) {
                $macros = $ing['macros_estimados'];
                $grams = (float) $ing['gramos'];

                $food = $this->resolveFood(
                    $ing['nombre'],
                    (int) $macros['P'],
                    (int) $macros['C'],
                    (int) $macros['G'],
                    (int) $macros['kcal'],
                    (int) $grams,
                    (int) ($ing['cantidad'] ?? ($ing['quantity'] ?? 1))
                );

                FoodRecipeItem::create([
                    'recipe_id' => $recipe->id,
                    'food_id' => $food->id,
                    'grams' => $grams,
                ]);
            }

            return $recipe;
        });

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Receta guardada con éxito en tus recetas compuestas',
                'recipe' => $recipe->load('items.food'),
            ], 201);
        }

        return redirect()->route('pantry.index')
            ->with('success', 'Receta guardada con éxito en tus recetas compuestas.');
    }

    /**
     * Resolve name to an existing Food record, or create a new one dynamically.
     */
    protected function resolveFood(string $name, int $protein, int $carbs, int $fat, int $kcal, int $grams, int $quantity = 1): Food
    {
        $normalizedName = trim($name);

        $food = Food::whereRaw('LOWER(name) = ?', [strtolower($normalizedName)])->first();
        if ($food) {
            return $food;
        }

        $alias = FoodAlias::whereRaw('LOWER(alias) = ?', [strtolower($normalizedName)])->first();
        if ($alias && $alias->food) {
            return $alias->food;
        }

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
}
