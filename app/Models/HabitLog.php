<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HabitLogStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Database\Factories\HabitLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([UserScope::class])]
#[Fillable(['habit_id', 'scheduled_local_date', 'completed_at', 'status', 'value_completed', 'notes'])]
class HabitLog extends Model
{
    /** @use HasFactory<HabitLogFactory> */
    use BelongsToUser, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_local_date' => 'date',
            'completed_at' => 'datetime',
            'status' => HabitLogStatus::class,
            'value_completed' => 'integer',
        ];
    }

    /**
     * Get the habit associated with this log.
     *
     * @return BelongsTo<Habit, $this>
     */
    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }
}
