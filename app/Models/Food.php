<?php

namespace App\Models;

use Database\Factories\FoodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'calories', 'protein', 'carbs', 'fats', 'default_grams'])]
class Food extends Model
{
    /** @use HasFactory<FoodFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'foods';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'calories' => 'integer',
            'protein' => 'float',
            'carbs' => 'float',
            'fats' => 'float',
            'default_grams' => 'integer',
        ];
    }

    /**
     * Get the aliases associated with the food.
     *
     * @return HasMany<FoodAlias, $this>
     */
    public function aliases(): HasMany
    {
        return $this->hasMany(FoodAlias::class);
    }

    /**
     * Get the recipe items associated with the food.
     *
     * @return HasMany<FoodRecipeItem, $this>
     */
    public function recipeItems(): HasMany
    {
        return $this->hasMany(FoodRecipeItem::class);
    }
}
