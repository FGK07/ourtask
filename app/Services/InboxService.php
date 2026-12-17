<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InboxItemStatus;
use App\Enums\TaskPriority;
use App\Models\InboxItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InboxService
{
    /**
     * Quick-capture a new inbox item with unprocessed status.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): InboxItem
    {
        return DB::transaction(function () use ($user, $data): InboxItem {
            $priority = isset($data['priority'])
                ? ($data['priority'] instanceof TaskPriority ? $data['priority'] : TaskPriority::from((string) $data['priority']))
                : TaskPriority::None;

            return $user->inboxItems()->create([
                'title' => trim((string) $data['title']),
                'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null,
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
                'due_date' => $data['due_date'] ?? null,
                'priority' => $priority,
                'labels' => $this->normalizeLabels($data['labels'] ?? []),
                'subtasks' => $this->normalizeSubtasks($data['subtasks'] ?? []),
                'status' => InboxItemStatus::Unprocessed,
            ]);
        });
    }

    /**
     * Update an existing inbox item while it has not yet been converted to a task.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(InboxItem $item, array $data): InboxItem
    {
        if ($item->isConverted()) {
            throw ValidationException::withMessages([
                'inbox_item' => __('ourtask.inbox.already_converted'),
            ]);
        }

        return DB::transaction(function () use ($item, $data): InboxItem {
            $payload = [];

            if (array_key_exists('title', $data)) {
                $payload['title'] = trim((string) $data['title']);
            }

            if (array_key_exists('description', $data)) {
                $desc = $data['description'] !== null ? trim((string) $data['description']) : '';
                $payload['description'] = $desc !== '' ? $desc : null;
            }

            if (array_key_exists('notes', $data)) {
                $notes = $data['notes'] !== null ? trim((string) $data['notes']) : '';
                $payload['notes'] = $notes !== '' ? $notes : null;
            }

            if (array_key_exists('due_date', $data)) {
                $payload['due_date'] = $data['due_date'] !== '' ? $data['due_date'] : null;
            }

            if (array_key_exists('priority', $data)) {
                $payload['priority'] = $data['priority'] instanceof TaskPriority
                    ? $data['priority']
                    : TaskPriority::from((string) $data['priority']);
            }

            if (array_key_exists('labels', $data)) {
                $payload['labels'] = $this->normalizeLabels($data['labels'] ?? []);
            }

            if (array_key_exists('subtasks', $data)) {
                $payload['subtasks'] = $this->normalizeSubtasks($data['subtasks'] ?? []);
            }

            $item->fill($payload);
            $item->save();

            return $item->refresh();
        });
    }

    /**
     * Archive an inbox item without deleting it.
     */
    public function archive(InboxItem $item): InboxItem
    {
        $item->status = InboxItemStatus::Archived;
        $item->archived_at = now();
        $item->save();

        return $item->refresh();
    }

    /**
     * Restore an archived inbox item back to unprocessed (or processed if already converted).
     */
    public function restore(InboxItem $item): InboxItem
    {
        $item->status = $item->isConverted()
            ? InboxItemStatus::Processed
            : InboxItemStatus::Unprocessed;
        $item->archived_at = null;
        $item->save();

        return $item->refresh();
    }

    /**
     * Delete only the inbox item without touching any converted Task.
     */
    public function delete(InboxItem $item): void
    {
        $item->delete();
    }

    /**
     * List inbox items for a user with optional status/priority/search filters.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, InboxItem>
     */
    public function listForUser(User $user, array $filters = []): Collection
    {
        $query = InboxItem::query()
            ->where('user_id', $user->id)
            ->with(['convertedTask.project']);

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['search'])) {
            $needle = '%'.mb_strtolower(trim((string) $filters['search'])).'%';
            $query->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(title) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(notes, \'\')) LIKE ?', [$needle]);
            });
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    /**
     * Compute tab counts for a user's inbox items.
     *
     * @return array{all: int, unprocessed: int, processed: int, archived: int}
     */
    public function countsForUser(User $user): array
    {
        $grouped = InboxItem::query()
            ->where('user_id', $user->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $unprocessed = (int) ($grouped[InboxItemStatus::Unprocessed->value] ?? 0);
        $processed = (int) ($grouped[InboxItemStatus::Processed->value] ?? 0);
        $archived = (int) ($grouped[InboxItemStatus::Archived->value] ?? 0);

        return [
            'all' => $unprocessed + $processed + $archived,
            'unprocessed' => $unprocessed,
            'processed' => $processed,
            'archived' => $archived,
        ];
    }

    /**
     * Normalize label chips into a unique, trimmed array of non-empty strings.
     *
     * @param  array<int, mixed>  $labels
     * @return array<int, string>
     */
    private function normalizeLabels(array $labels): array
    {
        $normalized = [];

        foreach ($labels as $label) {
            $clean = trim((string) $label);
            if ($clean !== '' && ! in_array($clean, $normalized, true)) {
                $normalized[] = mb_substr($clean, 0, 50);
            }
        }

        return $normalized;
    }

    /**
     * Normalize draft subtasks into [{title: string, is_completed: bool}].
     *
     * @param  array<int, mixed>  $subtasks
     * @return array<int, array{title: string, is_completed: bool}>
     */
    private function normalizeSubtasks(array $subtasks): array
    {
        $normalized = [];

        foreach ($subtasks as $subtask) {
            if (! is_array($subtask)) {
                continue;
            }

            $title = trim((string) ($subtask['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $normalized[] = [
                'title' => mb_substr($title, 0, 255),
                'is_completed' => (bool) ($subtask['is_completed'] ?? false),
            ];
        }

        return $normalized;
    }
}
