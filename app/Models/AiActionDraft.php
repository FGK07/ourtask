<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiDraftStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Database\Factories\AiActionDraftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([UserScope::class])]
#[Fillable(['feature_key', 'proposed_payload', 'status', 'resulting_entity_ids', 'expires_at'])]
class AiActionDraft extends Model
{
    /** @use HasFactory<AiActionDraftFactory> */
    use BelongsToUser, HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'proposed_payload' => 'array',
            'resulting_entity_ids' => 'array',
            'status' => AiDraftStatus::class,
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Determine whether this draft is still pending and has not expired.
     */
    public function isPending(): bool
    {
        return $this->status === AiDraftStatus::Pending && ! $this->isExpired();
    }

    /**
     * Determine whether this draft has passed its expiration timestamp.
     */
    public function isExpired(): bool
    {
        return $this->status === AiDraftStatus::Expired
            || ($this->expires_at !== null && $this->expires_at->isPast());
    }
}
