<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'date',
    'went_to_sleep_at',
    'woke_up_at',
    'duration_minutes',
    'quality',
])]
class SleepLog extends Model
{
    /**
     * Get the user that owns the sleep log.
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
            'went_to_sleep_at' => 'datetime',
            'woke_up_at' => 'datetime',
            'duration_minutes' => 'integer',
        ];
    }
}
