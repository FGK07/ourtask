<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiMode;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([UserScope::class])]
#[Fillable(['title', 'mode', 'is_archived'])]
class AiConversation extends Model
{
    use BelongsToUser, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => AiMode::class,
            'is_archived' => 'boolean',
        ];
    }

    /**
     * Get all messages in this conversation ordered chronologically.
     *
     * @return HasMany<AiMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class, 'conversation_id')->orderBy('created_at')->orderBy('id');
    }
}
