<?php

namespace App\Models;

use Database\Factories\FoodRecipeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'name'])]
class FoodRecipe extends Model
{
    /** @use HasFactory<FoodRecipeFactory> */
    use HasFactory;

    /**
     * Get the user that owns the recipe.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the recipe items associated with the recipe.
     *
     * @return HasMany<FoodRecipeItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(FoodRecipeItem::class, 'recipe_id');
    }
}
