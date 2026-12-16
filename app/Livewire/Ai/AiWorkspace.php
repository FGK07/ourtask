<?php

declare(strict_types=1);

namespace App\Livewire\Ai;

use App\Enums\AiDraftStatus;
use App\Enums\AiFeature;
use App\Exceptions\AiProviderException;
use App\Exceptions\AiQuotaExceededException;
use App\Models\AiActionDraft;
use App\Models\User;
use App\Services\Ai\AiGatewayService;
use App\Services\Ai\AiQuotaService;
use App\Services\HabitService;
use App\Services\TaskViewService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class AiWorkspace extends Component
{
    public string $featureKey = 'task_assistant';

    public string $prompt = '';

    public ?int $taskId = null;

    public int $workHours = 8;

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $lastPrompt = '';

    public bool $showUpgradeModal = false;

    /** @var array<string, array<int, array<string, mixed>>> */
    public array $draftItems = [];

    /** @var array<string, string> */
    public array $draftItemKeys = [];

    /** @var array<int, array<string, mixed>> */
    public array $chatHistory = [];

    public function mount(AiGatewayService $gatewayService): void
    {
        $this->dateFrom = now()->toDateString();
        $this->dateTo = now()->addDays(6)->toDateString();

        $user = Auth::user();
        if ($user !== null) {
            $this->chatHistory = $this->loadChatHistory($user);
        }

        $this->syncDraftItems($gatewayService);
    }

    public function selectQuickAction(string $action): void
    {
        $feature = AiFeature::tryFrom($action);
        if ($feature !== null) {
            $this->featureKey = $feature->value;
        }
    }

    public function useExample(string $text): void
    {
        $this->prompt = $text;
    }

    public function generate(AiGatewayService $gatewayService, ?string $submittedPrompt = null): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        Gate::authorize('create', AiActionDraft::class);

        if ($submittedPrompt !== null) {
            $this->prompt = $submittedPrompt;
        }

        $rawPrompt = trim($this->prompt);

        try {
            $validated = $this->validate([
                'featureKey' => ['required', Rule::enum(AiFeature::class)],
                'prompt' => ['nullable', 'string', 'max:2000'],
                'taskId' => [
                    'nullable',
                    'integer',
                    Rule::requiredIf(fn (): bool => $this->featureKey === AiFeature::TaskBreakdown->value),
                    Rule::exists('tasks', 'id')->where('user_id', $user->id),
                ],
                'workHours' => ['nullable', 'integer', 'min:1', 'max:16'],
                'dateFrom' => ['nullable', 'date_format:Y-m-d'],
                'dateTo' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
            ]);
        } catch (ValidationException $exception) {
            $firstMessage = collect($exception->errors())->flatten()->first() ?? __('validation.required', ['attribute' => 'prompt']);
            $this->prompt = $rawPrompt;
            $this->dispatch('notify', type: 'error', message: (string) $firstMessage);
            $this->dispatch('ai-generate-finished', status: 'error', restorePrompt: $rawPrompt);

            throw $exception;
        }

        $effectivePrompt = trim((string) ($validated['prompt'] ?? $rawPrompt));

        try {
            $draft = $gatewayService->generateDraft($user, [
                'feature_key' => $validated['featureKey'],
                'prompt' => $effectivePrompt,
                'task_id' => $validated['taskId'] ?? null,
                'work_hours' => $validated['workHours'] ?? 8,
                'date_from' => $validated['dateFrom'] ?: null,
                'date_to' => $validated['dateTo'] ?: null,
            ]);

            $this->lastPrompt = $effectivePrompt;
            $this->prompt = '';

            if ($effectivePrompt !== '') {
                $this->appendChatEntry($user, [
                    'id' => (string) Str::uuid(),
                    'role' => 'user',
                    'feature_key' => (string) $validated['featureKey'],
                    'content' => $effectivePrompt,
                    'created_at' => now()->toIso8601String(),
                ]);
            }

            $this->appendChatEntry($user, [
                'id' => (string) Str::uuid(),
                'role' => 'assistant',
                'feature_key' => $draft->feature_key,
                'draft_id' => (string) $draft->id,
                'draft_status' => $draft->status->value,
                'payload' => $draft->proposed_payload ?? [],
                'expires_at' => $draft->expires_at?->toIso8601String(),
                'created_at' => now()->toIso8601String(),
            ]);

            $this->syncDraftItems($gatewayService);

            $this->dispatch('notify', type: 'success', message: __('ourtask.ai.draft_generated'));
            $this->dispatch('ai-generate-finished', status: 'success');
        } catch (AiQuotaExceededException|AiProviderException|AuthorizationException|ValidationException $exception) {
            $message = $exception instanceof ValidationException
                ? (string) (collect($exception->errors())->flatten()->first() ?? $exception->getMessage())
                : $exception->getMessage();

            $this->prompt = $effectivePrompt;
            $this->dispatch('notify', type: 'error', message: $message);
            $this->dispatch('ai-generate-finished', status: 'error', restorePrompt: $effectivePrompt);
        }
    }

    public function removeDraftItem(string $draftId, int $index): void
    {
        if (! isset($this->draftItems[$draftId][$index])) {
            return;
        }

        unset($this->draftItems[$draftId][$index]);
        $this->draftItems[$draftId] = array_values($this->draftItems[$draftId]);
    }

    public function confirmDraft(string $draftId, AiGatewayService $gatewayService): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $draft = AiActionDraft::query()->findOrFail($draftId);
        Gate::authorize('confirm', $draft);

        $itemKey = $this->draftItemKeys[$draftId] ?? $this->resolveItemKey($draft->feature_key);
        $editedPayload = null;

        if ($itemKey !== null && isset($this->draftItems[$draftId])) {
            $editedPayload = [$itemKey => array_values($this->draftItems[$draftId])];
        }

        try {
            $confirmed = $gatewayService->confirmDraft($user, $draft, $editedPayload);
            unset($this->draftItems[$draftId], $this->draftItemKeys[$draftId]);
            $this->updateHistoryDraftStatus($user, $draftId, AiDraftStatus::Confirmed->value, $confirmed->proposed_payload ?? []);

            $this->dispatch('notify', type: 'success', message: __('ourtask.ai.draft_confirmed'));
        } catch (AuthorizationException|ValidationException $exception) {
            $this->dispatch('notify', type: 'error', message: $exception->getMessage());
        }
    }

    public function discardDraft(string $draftId, AiGatewayService $gatewayService): void
    {
        $user = Auth::user();
        $draft = AiActionDraft::query()->findOrFail($draftId);
        Gate::authorize('discard', $draft);

        try {
            $gatewayService->discardDraft($draft);
            unset($this->draftItems[$draftId], $this->draftItemKeys[$draftId]);

            if ($user !== null) {
                $this->updateHistoryDraftStatus($user, $draftId, AiDraftStatus::Discarded->value);
            }

            $this->dispatch('notify', type: 'success', message: __('ourtask.ai.draft_discarded'));
        } catch (ValidationException $exception) {
            $this->dispatch('notify', type: 'error', message: $exception->getMessage());
        }
    }

    public function clearHistory(): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        session()->forget($this->chatHistorySessionKey($user));
        session()->put($this->chatClearedAtSessionKey($user), now()->toIso8601String());
        $this->chatHistory = [];
        $this->lastPrompt = '';

        $this->dispatch('notify', type: 'success', message: __('ourtask.ai.history_cleared'));
    }

    public function render(
        AiQuotaService $quotaService,
        AiGatewayService $gatewayService,
        TaskViewService $taskViewService,
        HabitService $habitService,
    ): View {
        Gate::authorize('viewAny', AiActionDraft::class);

        $user = Auth::user();
        $drafts = $gatewayService->listPendingDrafts($user)->sortBy('created_at')->values();

        foreach ($drafts as $draft) {
            if (! array_key_exists($draft->id, $this->draftItems)) {
                $itemKey = $this->resolveItemKey($draft->feature_key);
                if ($itemKey !== null) {
                    $this->draftItemKeys[$draft->id] = $itemKey;
                    $this->draftItems[$draft->id] = array_values((array) ($draft->proposed_payload[$itemKey] ?? []));
                }
            }
        }

        $historyDraftIds = collect($this->chatHistory)
            ->pluck('draft_id')
            ->filter()
            ->all();

        $clearedAt = session()->get($this->chatClearedAtSessionKey($user));

        $unlinkedDrafts = $drafts
            ->reject(function (AiActionDraft $draft) use ($historyDraftIds, $clearedAt): bool {
                if (in_array((string) $draft->id, $historyDraftIds, true)) {
                    return true;
                }

                if (is_string($clearedAt) && $draft->created_at !== null) {
                    return $draft->created_at->lte(CarbonImmutable::parse($clearedAt));
                }

                return false;
            })
            ->values();

        return view('livewire.ai.ai-workspace', [
            'quota' => $quotaService->quotaSummary($user),
            'drafts' => $drafts,
            'unlinkedDrafts' => $unlinkedDrafts,
            'rootTasks' => $taskViewService->allTasks($user)->whereNull('parent_task_id')->values(),
            'activeHabitsCount' => $habitService->listActive($user)->count(),
            'isPro' => $user->isPro(),
        ]);
    }

    private function syncDraftItems(AiGatewayService $gatewayService): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $drafts = $gatewayService->listPendingDrafts($user);
        $activeIds = [];

        foreach ($drafts as $draft) {
            $activeIds[] = $draft->id;
            $itemKey = $this->resolveItemKey($draft->feature_key);
            if ($itemKey !== null && ! array_key_exists($draft->id, $this->draftItems)) {
                $this->draftItemKeys[$draft->id] = $itemKey;
                $this->draftItems[$draft->id] = array_values((array) ($draft->proposed_payload[$itemKey] ?? []));
            }
        }

        foreach (array_keys($this->draftItems) as $existingId) {
            if (! in_array($existingId, $activeIds, true)) {
                unset($this->draftItems[$existingId], $this->draftItemKeys[$existingId]);
            }
        }
    }

    private function resolveItemKey(string $featureKey): ?string
    {
        return match ($featureKey) {
            AiFeature::TaskAssistant->value => 'tasks',
            AiFeature::TaskBreakdown->value => 'subtasks',
            AiFeature::DailyPlanner->value => 'plan_items',
            AiFeature::Insights->value => 'suggested_tasks',
            AiFeature::HabitCoach->value => 'suggested_habits',
            default => null,
        };
    }

    private function chatHistorySessionKey(User $user): string
    {
        return "ai_chat_history_{$user->id}";
    }

    private function chatClearedAtSessionKey(User $user): string
    {
        return "ai_chat_cleared_at_{$user->id}";
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadChatHistory(User $user): array
    {
        $history = session()->get($this->chatHistorySessionKey($user), []);

        return is_array($history) ? array_values($history) : [];
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function appendChatEntry(User $user, array $entry): void
    {
        $this->chatHistory[] = $entry;
        $this->chatHistory = array_slice($this->chatHistory, -30);
        session()->put($this->chatHistorySessionKey($user), $this->chatHistory);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    private function updateHistoryDraftStatus(User $user, string $draftId, string $status, ?array $payload = null): void
    {
        $updated = false;

        foreach ($this->chatHistory as $index => $entry) {
            if (($entry['role'] ?? null) === 'assistant' && ($entry['draft_id'] ?? null) === $draftId) {
                $this->chatHistory[$index]['draft_status'] = $status;
                if ($payload !== null) {
                    $this->chatHistory[$index]['payload'] = $payload;
                }
                $updated = true;
            }
        }

        if ($updated) {
            session()->put($this->chatHistorySessionKey($user), $this->chatHistory);
        }
    }
}
