<?php

declare(strict_types=1);

namespace App\Http\Requests\Ai;

use App\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAiDraftRequest extends FormRequest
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
            'summary' => ['sometimes', 'string', 'max:1000'],
            'tasks' => ['sometimes', 'array'],
            'tasks.*.title' => ['required_with:tasks', 'string', 'max:255'],
            'tasks.*.description' => ['nullable', 'string', 'max:2000'],
            'tasks.*.priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'tasks.*.due_date' => ['nullable', 'date_format:Y-m-d'],
            'tasks.*.project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')->where('user_id', $userId)],
            'subtasks' => ['sometimes', 'array'],
            'subtasks.*.title' => ['required_with:subtasks', 'string', 'max:255'],
            'subtasks.*.description' => ['nullable', 'string', 'max:2000'],
            'subtasks.*.priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'subtasks.*.due_date' => ['nullable', 'date_format:Y-m-d'],
            'plan_items' => ['sometimes', 'array'],
            'plan_items.*.task_id' => ['nullable', 'integer', Rule::exists('tasks', 'id')->where('user_id', $userId)],
            'plan_items.*.title' => ['required_with:plan_items', 'string', 'max:255'],
            'plan_items.*.time_block' => ['sometimes', 'string', 'max:100'],
            'plan_items.*.priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'suggested_tasks' => ['sometimes', 'array'],
            'suggested_tasks.*.title' => ['required_with:suggested_tasks', 'string', 'max:255'],
            'suggested_tasks.*.priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'suggested_habits' => ['sometimes', 'array'],
            'suggested_habits.*.name' => ['required_with:suggested_habits', 'string', 'max:150'],
            'suggested_habits.*.description' => ['nullable', 'string', 'max:1000'],
            'suggested_habits.*.frequency_type' => ['sometimes', Rule::in(['daily', 'weekdays'])],
        ];
    }
}
