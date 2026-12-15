<?php

declare(strict_types=1);

namespace App\Http\Requests\Ai;

use App\Enums\AiFeature;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateAiDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'feature_key' => ['required', Rule::enum(AiFeature::class)],
            'prompt' => ['nullable', 'string', 'max:2000'],
            'task_id' => [
                'nullable',
                'integer',
                Rule::requiredIf(fn (): bool => $this->input('feature_key') === AiFeature::TaskBreakdown->value),
                Rule::exists('tasks', 'id')->where('user_id', $userId),
            ],
            'work_hours' => ['nullable', 'integer', 'min:1', 'max:16'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
