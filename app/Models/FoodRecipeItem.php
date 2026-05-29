<?php

namespace App\Models;

use Database\Factories\FoodRecipeItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['recipe_id', 'food_id', 'grams'])]
class FoodRecipeItem extends Model
{
    /** @use HasFactory<FoodRecipeItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grams' => 'float',
        ];
    }

    /**
     * Get the recipe that owns this item.
     *
     * @return BelongsTo<FoodRecipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(FoodRecipe::class, 'recipe_id');
    }

    /**
     * Get the food associated with this item.
     *
     * @return BelongsTo<Food, $this>
     */
    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}
