<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserPlan;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Database\Factories\AiUsageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([UserScope::class])]
#[Fillable(['plan_snapshot', 'feature_key', 'units_used', 'provider', 'model', 'reset_period'])]
class AiUsage extends Model
{
    /** @use HasFactory<AiUsageFactory> */
    use BelongsToUser, HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'ai_usage';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plan_snapshot' => UserPlan::class,
            'units_used' => 'integer',
        ];
    }
}
