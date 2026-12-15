<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Habit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Habit
 */
class HabitResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status->value,
            'start_date' => $this->start_date?->toDateString(),
            'timezone_context' => $this->timezone_context,
            'active_schedule' => $this->whenLoaded('activeSchedule', fn (): ?array => $this->activeSchedule ? [
                'id' => $this->activeSchedule->id,
                'frequency_type' => $this->activeSchedule->frequency_type->value,
                'weekdays' => $this->activeSchedule->weekdays,
                'effective_from' => $this->activeSchedule->effective_from?->toDateString(),
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
