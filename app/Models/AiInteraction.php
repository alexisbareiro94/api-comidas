<?php

namespace App\Models;

use Database\Factories\AiInteractionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'context_json', 'prompt', 'response', 'tokens_used'])]
class AiInteraction extends Model
{
    /** @use HasFactory<AiInteractionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'context_json' => 'array',
            'tokens_used' => 'integer',
        ];
    }

    /**
     * Get the user that made the interaction.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
