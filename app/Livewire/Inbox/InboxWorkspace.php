<?php

declare(strict_types=1);

namespace App\Livewire\Inbox;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Models\InboxItem;
use App\Models\Project;
use App\Services\InboxConversionService;
use App\Services\InboxService;
use App\Services\TaskViewService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;

class InboxWorkspace extends Component
{
    public string $inboxFilter = 'all';

    public string $inboxSort = 'newest';

    public string $priorityFilter = '';

    public string $search = '';

    public ?int $selectedItemId = null;

    // Quick Add Modal state
    public bool $showQuickAddModal = false;

    public string $quickTitle = '';

    public string $quickDescription = '';

    public string $quickNotes = '';

    public string $quickDueDate = '';

    public string $quickPriority = 'none';

    // Inspector state
    public string $inspectorTitle = '';

    public string $inspectorDescription = '';

    public string $inspectorNotes = '';

    public string $inspectorDueDate = '';

    public string $inspectorPriority = 'none';

    /** @var array<int, string> */
    public array $inspectorLabels = [];

    public string $newLabelInput = '';

    /** @var array<int, array{title: string, is_completed: bool}> */
    public array $inspectorSubtasks = [];

    public string $newSubtaskTitle = '';

    public string $targetProjectId = '';

    public function setInboxFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'unprocessed', 'processed', 'archived'], true)) {
            $this->inboxFilter = $filter;
        }
    }

    public function openQuickAdd(): void
    {
        $this->resetValidation();
        $this->reset(['quickTitle', 'quickDescription', 'quickNotes', 'quickDueDate']);
        $this->quickPriority = TaskPriority::None->value;
        $this->showQuickAddModal = true;
    }

    public function closeQuickAdd(): void
    {
        $this->showQuickAddModal = false;
        $this->resetValidation();
    }

    public function createQuickItem(InboxService $inboxService): void
    {
        $user = Auth::user();

        try {
            Gate::authorize('create', InboxItem::class);

            $validated = $this->validate([
                'quickTitle' => ['required', 'string', 'max:255'],
                'quickDescription' => ['nullable', 'string'],
                'quickNotes' => ['nullable', 'string'],
                'quickDueDate' => ['nullable', 'date_format:Y-m-d'],
                'quickPriority' => ['required', Rule::enum(TaskPriority::class)],
            ], [
                'quickTitle.required' => __('ourtask.validation.task_title_required'),
                'quickTitle.max' => __('ourtask.validation.task_title_max'),
                'quickDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'quickPriority.enum' => __('ourtask.validation.task_priority_invalid'),
            ]);

            $item = $inboxService->create($user, [
                'title' => $validated['quickTitle'],
                'description' => $validated['quickDescription'] ?? null,
                'notes' => $validated['quickNotes'] ?? null,
                'due_date' => $validated['quickDueDate'] !== '' ? $validated['quickDueDate'] : null,
                'priority' => $validated['quickPriority'],
            ]);

            $this->reset(['quickTitle', 'quickDescription', 'quickNotes', 'quickDueDate']);
            $this->quickPriority = TaskPriority::None->value;
            $this->showQuickAddModal = false;

            $this->selectItem($item->id);
            $this->dispatchInboxCount($inboxService);
            $this->dispatch('notify', type: 'success', message: __('ourtask.inbox.captured_notice'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function selectItem(int $itemId): void
    {
        try {
            $item = InboxItem::query()->with('convertedTask.project')->findOrFail($itemId);
            Gate::authorize('view', $item);

            $this->selectedItemId = $item->id;
            $this->hydrateInspector($item);
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function closeInspector(): void
    {
        $this->selectedItemId = null;
    }

    public function saveInspector(InboxService $inboxService): void
    {
        if ($this->selectedItemId === null) {
            return;
        }

        try {
            $item = InboxItem::query()->findOrFail($this->selectedItemId);
            Gate::authorize('update', $item);

            if ($item->isConverted()) {
                $this->dispatch('notify', type: 'error', message: __('ourtask.inbox.already_converted'));

                return;
            }

            $validated = $this->validate([
                'inspectorTitle' => ['required', 'string', 'max:255'],
                'inspectorDescription' => ['nullable', 'string'],
                'inspectorNotes' => ['nullable', 'string'],
                'inspectorDueDate' => ['nullable', 'date_format:Y-m-d'],
                'inspectorPriority' => ['required', Rule::enum(TaskPriority::class)],
            ], [
                'inspectorTitle.required' => __('ourtask.validation.task_title_required'),
                'inspectorTitle.max' => __('ourtask.validation.task_title_max'),
                'inspectorDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'inspectorPriority.enum' => __('ourtask.validation.task_priority_invalid'),
            ]);

            $updated = $inboxService->update($item, [
                'title' => $validated['inspectorTitle'],
                'description' => $validated['inspectorDescription'],
                'notes' => $validated['inspectorNotes'],
                'due_date' => $validated['inspectorDueDate'] !== '' ? $validated['inspectorDueDate'] : null,
                'priority' => $validated['inspectorPriority'],
                'labels' => $this->inspectorLabels,
                'subtasks' => $this->inspectorSubtasks,
            ]);

            $this->hydrateInspector($updated);
            $this->dispatch('notify', type: 'success', message: __('ourtask.inbox.updated_notice'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function addLabel(InboxService $inboxService): void
    {
        $clean = trim($this->newLabelInput);
        if ($clean === '' || $this->selectedItemId === null) {
            return;
        }

        if (! in_array($clean, $this->inspectorLabels, true)) {
            $this->inspectorLabels[] = mb_substr($clean, 0, 50);
        }

        $this->newLabelInput = '';
        $this->saveInspector($inboxService);
    }

    public function removeLabel(int $index, InboxService $inboxService): void
    {
        if (! isset($this->inspectorLabels[$index]) || $this->selectedItemId === null) {
            return;
        }

        unset($this->inspectorLabels[$index]);
        $this->inspectorLabels = array_values($this->inspectorLabels);
        $this->saveInspector($inboxService);
    }

    public function addDraftSubtask(InboxService $inboxService): void
    {
        $clean = trim($this->newSubtaskTitle);
        if ($clean === '' || $this->selectedItemId === null) {
            return;
        }

        $this->inspectorSubtasks[] = [
            'title' => mb_substr($clean, 0, 255),
            'is_completed' => false,
        ];

        $this->newSubtaskTitle = '';
        $this->saveInspector($inboxService);
    }

    public function toggleDraftSubtask(int $index, InboxService $inboxService): void
    {
        if (! isset($this->inspectorSubtasks[$index]) || $this->selectedItemId === null) {
            return;
        }

        $this->inspectorSubtasks[$index]['is_completed'] = ! $this->inspectorSubtasks[$index]['is_completed'];
        $this->saveInspector($inboxService);
    }

    public function removeDraftSubtask(int $index, InboxService $inboxService): void
    {
        if (! isset($this->inspectorSubtasks[$index]) || $this->selectedItemId === null) {
            return;
        }

        unset($this->inspectorSubtasks[$index]);
        $this->inspectorSubtasks = array_values($this->inspectorSubtasks);
        $this->saveInspector($inboxService);
    }

    public function moveToTasks(InboxConversionService $conversionService, InboxService $inboxService): void
    {
        $this->convertSelectedItem($conversionService, $inboxService, null);
    }

    public function moveToProject(InboxConversionService $conversionService, InboxService $inboxService): void
    {
        $user = Auth::user();

        try {
            $validated = $this->validate([
                'targetProjectId' => [
                    'required',
                    Rule::exists('projects', 'id')->where('user_id', $user->id),
                ],
            ], [
                'targetProjectId.required' => __('ourtask.inbox.select_project_required'),
                'targetProjectId.exists' => __('ourtask.validation.project_not_found'),
            ]);

            $this->convertSelectedItem($conversionService, $inboxService, (int) $validated['targetProjectId']);
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        }
    }

    public function archiveItem(int $itemId, InboxService $inboxService): void
    {
        try {
            $item = InboxItem::query()->findOrFail($itemId);
            Gate::authorize('update', $item);

            $archived = $inboxService->archive($item);

            if ($this->selectedItemId === $itemId) {
                $this->hydrateInspector($archived);
            }

            $this->dispatchInboxCount($inboxService);
            $this->dispatch('notify', type: 'success', message: __('ourtask.inbox.archived_notice'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function restoreItem(int $itemId, InboxService $inboxService): void
    {
        try {
            $item = InboxItem::query()->findOrFail($itemId);
            Gate::authorize('update', $item);

            $restored = $inboxService->restore($item);

            if ($this->selectedItemId === $itemId) {
                $this->hydrateInspector($restored);
            }

            $this->dispatchInboxCount($inboxService);
            $this->dispatch('notify', type: 'success', message: __('ourtask.inbox.restored_notice'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function deleteItem(int $itemId, InboxService $inboxService): void
    {
        try {
            $item = InboxItem::query()->findOrFail($itemId);
            Gate::authorize('delete', $item);

            $inboxService->delete($item);

            if ($this->selectedItemId === $itemId) {
                $this->selectedItemId = null;
            }

            $this->dispatchInboxCount($inboxService);
            $this->dispatch('notify', type: 'success', message: __('ourtask.inbox.deleted_notice'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render(InboxService $inboxService, TaskViewService $taskViewService): View
    {
        $user = Auth::user();
        $localToday = $taskViewService->userLocalToday($user);
        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
        $localYesterday = CarbonImmutable::parse($localToday, $timezone)->subDay()->toDateString();

        $inboxCounts = $inboxService->countsForUser($user);

        $items = $inboxService->listForUser($user, [
            'status' => $this->inboxFilter,
            'priority' => $this->priorityFilter !== '' ? $this->priorityFilter : null,
            'search' => $this->search,
        ]);

        $priorityRank = [
            TaskPriority::High->value => 0,
            TaskPriority::Medium->value => 1,
            TaskPriority::Low->value => 2,
            TaskPriority::None->value => 3,
        ];

        $items = match ($this->inboxSort) {
            'oldest' => $items->sortBy(fn (InboxItem $item): int => $item->created_at?->getTimestamp() ?? 0)->values(),
            'priority' => $items->sortBy(fn (InboxItem $item): array => [
                $priorityRank[$item->priority->value] ?? 3,
                -($item->created_at?->getTimestamp() ?? 0),
            ])->values(),
            'due_date' => $items->sortBy(fn (InboxItem $item): array => [
                $item->due_date === null ? 1 : 0,
                $item->due_date?->getTimestamp() ?? PHP_INT_MAX,
                -($item->created_at?->getTimestamp() ?? 0),
            ])->values(),
            default => $items->sortByDesc(fn (InboxItem $item): int => $item->created_at?->getTimestamp() ?? 0)->values(),
        };

        $todayItems = $items->filter(fn (InboxItem $item): bool => $item->created_at?->setTimezone($timezone)->toDateString() === $localToday)->values();
        $yesterdayItems = $items->filter(fn (InboxItem $item): bool => $item->created_at?->setTimezone($timezone)->toDateString() === $localYesterday)->values();
        $earlierItems = $items->filter(function (InboxItem $item) use ($timezone, $localToday, $localYesterday): bool {
            $date = $item->created_at?->setTimezone($timezone)->toDateString();

            return $date !== $localToday && $date !== $localYesterday;
        })->values();

        $inboxGroups = collect([
            'today' => $todayItems,
            'yesterday' => $yesterdayItems,
            'earlier' => $earlierItems,
        ])->filter(fn ($group): bool => $group->isNotEmpty());

        $selectedItem = null;
        if ($this->selectedItemId !== null) {
            $selectedItem = $items->firstWhere('id', $this->selectedItemId)
                ?? InboxItem::query()->with('convertedTask.project')->find($this->selectedItemId);
            if ($selectedItem === null) {
                $this->selectedItemId = null;
            }
        }

        $activeProjects = Project::query()
            ->where('status', ProjectStatus::Active)
            ->orderBy('name')
            ->get();

        return view('livewire.inbox.inbox-workspace', [
            'inboxGroups' => $inboxGroups,
            'inboxCounts' => $inboxCounts,
            'selectedItem' => $selectedItem,
            'activeProjects' => $activeProjects,
        ]);
    }

    private function convertSelectedItem(InboxConversionService $conversionService, InboxService $inboxService, ?int $projectId): void
    {
        if ($this->selectedItemId === null) {
            return;
        }

        try {
            $item = InboxItem::query()->findOrFail($this->selectedItemId);
            Gate::authorize('convert', $item);

            $task = $conversionService->convertToTask($item, $projectId);
            $refreshed = $item->refresh()->load('convertedTask.project');
            $this->hydrateInspector($refreshed);
            $this->targetProjectId = '';

            $this->dispatchInboxCount($inboxService);

            if ($projectId !== null) {
                $projectName = $task->project?->name ?? '';
                $this->dispatch('notify', type: 'success', message: __('ourtask.inbox.moved_to_project_notice', ['project' => $projectName]));
            } else {
                $this->dispatch('notify', type: 'success', message: __('ourtask.inbox.moved_to_tasks_notice'));
            }
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    private function dispatchInboxCount(InboxService $inboxService): void
    {
        $counts = $inboxService->countsForUser(Auth::user());
        $this->dispatch('inbox-count-updated', count: $counts['unprocessed'] ?? 0);
    }

    private function hydrateInspector(InboxItem $item): void
    {
        $this->inspectorTitle = $item->title;
        $this->inspectorDescription = (string) ($item->description ?? '');
        $this->inspectorNotes = (string) ($item->notes ?? '');
        $this->inspectorDueDate = $item->due_date?->format('Y-m-d') ?? '';
        $this->inspectorPriority = $item->priority->value;
        $this->inspectorLabels = is_array($item->labels) ? array_values($item->labels) : [];
        $this->inspectorSubtasks = is_array($item->subtasks) ? array_values($item->subtasks) : [];
        $this->newLabelInput = '';
        $this->newSubtaskTitle = '';
        $this->targetProjectId = '';
    }
}
