<?php

namespace App\Models;

use Database\Factories\MealItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'meal_id',
    'food_id',
    'grams',
    'calculated_protein',
    'calculated_carbs',
    'calculated_fats',
    'calculated_kcal',
])]
class MealItem extends Model
{
    /** @use HasFactory<MealItemFactory> */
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
            'calculated_protein' => 'float',
            'calculated_carbs' => 'float',
            'calculated_fats' => 'float',
            'calculated_kcal' => 'integer',
        ];
    }

    /**
     * Get the meal that owns this item.
     *
     * @return BelongsTo<Meal, $this>
     */
    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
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
