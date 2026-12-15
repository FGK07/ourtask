<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;
        /** @var Task|null $currentTask */
        $currentTask = $this->route('task');

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['sometimes', 'required', Rule::enum(TaskStatus::class)],
            'priority' => ['sometimes', 'required', Rule::enum(TaskPriority::class)],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where('user_id', $userId),
            ],
            'parent_task_id' => [
                'nullable',
                'integer',
                Rule::exists('tasks', 'id')->where('user_id', $userId),
                function (string $attribute, mixed $value, Closure $fail) use ($userId, $currentTask): void {
                    if ($value === null) {
                        return;
                    }

                    if ($currentTask !== null && (int) $value === $currentTask->id) {
                        $fail(__('ourtask.validation.subtask_self_parent'));

                        return;
                    }

                    if ($currentTask !== null && $currentTask->subtasks()->exists()) {
                        $fail(__('ourtask.validation.subtask_max_depth'));

                        return;
                    }

                    $parent = Task::query()
                        ->where('user_id', $userId)
                        ->find($value);

                    if ($parent !== null && $parent->parent_task_id !== null) {
                        $fail(__('ourtask.validation.subtask_max_depth'));
                    }
                },
            ],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => __('ourtask.validation.task_title_required'),
            'title.max' => __('ourtask.validation.task_title_max'),
            'status.enum' => __('ourtask.validation.task_status_invalid'),
            'priority.enum' => __('ourtask.validation.task_priority_invalid'),
            'due_date.date_format' => __('ourtask.validation.task_due_date_invalid'),
            'project_id.exists' => __('ourtask.validation.project_not_found'),
            'parent_task_id.exists' => __('ourtask.validation.parent_task_not_found'),
        ];
    }
}
