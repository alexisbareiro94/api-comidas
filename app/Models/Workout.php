<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'date', 'start_time', 'period', 'muscular_groups', 'intensity', 'duration_minutes', 'skipped'])]
class Workout extends Model
{
    /**
     * Get the user that logged the workout.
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
            'date' => 'date:Y-m-d',
            'muscular_groups' => 'array',
            'duration_minutes' => 'integer',
            'skipped' => 'boolean',
        ];
    }
}
