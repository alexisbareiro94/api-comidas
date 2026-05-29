<?php

namespace App\Models;

use Database\Factories\FoodAliasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['food_id', 'alias'])]
class FoodAlias extends Model
{
    /** @use HasFactory<FoodAliasFactory> */
    use HasFactory;

    /**
     * Get the food associated with the alias.
     *
     * @return BelongsTo<Food, $this>
     */
    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}
