<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AiActionDraft;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiActionDraft
 */
class AiActionDraftResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'feature_key' => $this->feature_key,
            'proposed_payload' => $this->proposed_payload,
            'status' => $this->status->value,
            'resulting_entity_ids' => $this->resulting_entity_ids,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
