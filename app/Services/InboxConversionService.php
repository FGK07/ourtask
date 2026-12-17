<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InboxItemStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\InboxItem;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class InboxConversionService
{
    /**
     * Convert an inbox item into a real Task (optionally inside a Project) once.
     */
    public function convertToTask(InboxItem $item, ?int $projectId = null): Task
    {
        if ($item->converted_task_id !== null) {
            throw ValidationException::withMessages([
                'inbox_item' => __('ourtask.inbox.already_converted'),
            ]);
        }

        if ($projectId !== null) {
            $projectExists = Project::query()
                ->where('id', $projectId)
                ->where('user_id', $item->user_id)
                ->exists();

            if (! $projectExists) {
                throw ValidationException::withMessages([
                    'project_id' => __('ourtask.validation.project_not_found'),
                ]);
            }
        }

        DB::beginTransaction();

        try {
            $lockedItem = InboxItem::query()
                ->where('id', $item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedItem->converted_task_id !== null) {
                throw ValidationException::withMessages([
                    'inbox_item' => __('ourtask.inbox.already_converted'),
                ]);
            }

            $combinedDescription = $this->mergeDescriptionAndNotes(
                $lockedItem->description,
                $lockedItem->notes,
            );

            $task = new Task([
                'project_id' => $projectId,
                'parent_task_id' => null,
                'title' => $lockedItem->title,
                'description' => $combinedDescription,
                'status' => TaskStatus::Todo,
                'priority' => $lockedItem->priority ?? TaskPriority::None,
                'due_date' => $lockedItem->due_date?->toDateString(),
                'completed_at' => null,
            ]);
            $task->user_id = $lockedItem->user_id;
            $task->save();

            foreach ($lockedItem->subtasks ?? [] as $draftSubtask) {
                if (! is_array($draftSubtask)) {
                    continue;
                }

                $subTitle = trim((string) ($draftSubtask['title'] ?? ''));
                if ($subTitle === '') {
                    continue;
                }

                $isCompleted = (bool) ($draftSubtask['is_completed'] ?? false);

                $subtask = new Task([
                    'project_id' => $projectId,
                    'parent_task_id' => $task->id,
                    'title' => $subTitle,
                    'description' => null,
                    'status' => $isCompleted ? TaskStatus::Completed : TaskStatus::Todo,
                    'priority' => TaskPriority::None,
                    'due_date' => null,
                    'completed_at' => $isCompleted ? now() : null,
                ]);
                $subtask->user_id = $lockedItem->user_id;
                $subtask->save();
            }

            $lockedItem->status = InboxItemStatus::Processed;
            $lockedItem->converted_task_id = $task->id;
            $lockedItem->converted_at = now();
            $lockedItem->archived_at = null;
            $lockedItem->save();

            DB::commit();

            return $task->load(['subtasks', 'project']);
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Merge inbox item description and notes into a single task description.
     */
    private function mergeDescriptionAndNotes(?string $description, ?string $notes): ?string
    {
        $parts = array_values(array_filter([
            $description !== null ? trim($description) : '',
            $notes !== null ? trim($notes) : '',
        ], fn (string $part): bool => $part !== ''));

        if ($parts === []) {
            return null;
        }

        return implode("\n\n", $parts);
    }
}
