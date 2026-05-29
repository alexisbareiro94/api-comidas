<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'protein', 'carbs', 'fat', 'calories'])]
class FoodMap extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'protein' => 'float',
            'carbs' => 'float',
            'fat' => 'float',
            'calories' => 'integer',
        ];
    }
}
