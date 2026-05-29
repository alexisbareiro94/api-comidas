<?php

namespace App\Models;

use Database\Factories\UserAllergyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name'])]
class UserAllergy extends Model
{
    /** @use HasFactory<UserAllergyFactory> */
    use HasFactory;

    /**
     * Get the user that owns the allergy.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
