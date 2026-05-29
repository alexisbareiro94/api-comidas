<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'peso_kg', 'altura_cm', 'objetivo', 'calorias_objetivo', 'proteina_objetivo_g', 'grasas_objetivo_g', 'hora_dormir', 'hora_levantarse'])]
class UserProfile extends Model
{
    /**
     * Get the user that owns the profile.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'peso_kg' => 'float',
            'altura_cm' => 'float',
            'calorias_objetivo' => 'integer',
            'proteina_objetivo_g' => 'integer',
            'grasas_objetivo_g' => 'integer',
        ];
    }
}
