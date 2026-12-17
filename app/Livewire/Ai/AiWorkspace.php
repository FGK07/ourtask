<?php

declare(strict_types=1);

namespace App\Livewire\Ai;

use App\Enums\AiDraftStatus;
use App\Enums\AiFeature;
use App\Enums\AiMode;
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

    public string $mode = 'chat';

    public bool $useContext = true;

    public ?int $activeConversationId = null;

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

    /** @var array<int, array<string, mixed>> */
    public array $sessions = [];

    public string $activeSessionId = '';

    public string $activeSessionTitle = '';

    public function mount(AiGatewayService $gatewayService): void
    {
        $this->dateFrom = now()->toDateString();
        $this->dateTo = now()->addDays(6)->toDateString();
        $this->activeSessionTitle = __('ourtask.ai.new_chat');

        $user = Auth::user();
        if ($user !== null) {
            $this->initializeSessions($user);
        }

        $this->syncDraftItems($gatewayService);
    }

    public function selectQuickAction(string $action): void
    {
        $feature = AiFeature::tryFrom($action);
        if ($feature !== null) {
            $this->featureKey = $feature->value;
            $this->mode = AiMode::fromFeature($feature)->value;

            $user = Auth::user();
            if ($user !== null) {
                $this->syncActiveSessionMode($user);
            }
        }
    }

    public function selectMode(string $mode): void
    {
        $aiMode = AiMode::tryFrom($mode);
        if ($aiMode !== null) {
            $this->mode = $aiMode->value;
            $this->featureKey = $aiMode->toAiFeature()->value;

            $user = Auth::user();
            if ($user !== null) {
                $this->syncActiveSessionMode($user);
            }
        }
    }

    public function regenerateLast(AiGatewayService $gatewayService): void
    {
        if (trim($this->lastPrompt) === '') {
            return;
        }

        $this->generate($gatewayService, $this->lastPrompt);
    }

    public function setMessageFeedback(string $entryId, string $feedback): void
    {
        $user = Auth::user();
        if ($user === null || ! in_array($feedback, ['up', 'down'], true)) {
            return;
        }

        foreach ($this->chatHistory as $idx => $entry) {
            if (($entry['id'] ?? '') === $entryId) {
                $current = $entry['feedback'] ?? null;
                $this->chatHistory[$idx]['feedback'] = $current === $feedback ? null : $feedback;
                break;
            }
        }

        foreach ($this->sessions as $sIdx => $session) {
            if (($session['id'] ?? '') === $this->activeSessionId) {
                $this->sessions[$sIdx]['messages'] = $this->chatHistory;
                $this->persistSessions($user);
                break;
            }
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

    public function newSession(): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $sessionId = (string) Str::uuid();
        $defaultTitle = __('ourtask.ai.new_chat');

        $newSession = [
            'id' => $sessionId,
            'title' => $defaultTitle,
            'has_custom_title' => false,
            'mode' => $this->featureKey,
            'updated_at' => now()->toIso8601String(),
            'messages' => [],
        ];

        array_unshift($this->sessions, $newSession);
        $this->sessions = array_slice($this->sessions, 0, 15);
        $this->activeSessionId = $sessionId;
        $this->activeSessionTitle = $defaultTitle;
        $this->chatHistory = [];
        $this->lastPrompt = '';

        session()->put($this->chatClearedAtSessionKey($user), now()->toIso8601String());
        $this->persistSessions($user);

        $this->dispatch('notify', type: 'success', message: __('ourtask.ai.session_created'));
        $this->dispatch('ai-session-switched');
    }

    public function switchSession(string $sessionId): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $target = collect($this->sessions)->firstWhere('id', $sessionId);
        if (! is_array($target)) {
            return;
        }

        $this->activeSessionId = (string) $target['id'];
        $this->activeSessionTitle = (string) ($target['title'] ?? __('ourtask.ai.new_chat'));
        $this->chatHistory = is_array($target['messages'] ?? null) ? array_values($target['messages']) : [];
        $this->lastPrompt = '';

        $mode = (string) ($target['mode'] ?? '');
        if (AiFeature::tryFrom($mode) !== null) {
            $this->featureKey = $mode;
        }

        session()->put($this->activeSessionSessionKey($user), $this->activeSessionId);
        $this->dispatch('ai-session-switched');
    }

    public function renameSession(string $sessionId, string $newTitle): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $trimmed = trim(mb_substr($newTitle, 0, 80));
        if ($trimmed === '') {
            return;
        }

        $found = false;
        foreach ($this->sessions as $index => $session) {
            if (($session['id'] ?? '') === $sessionId) {
                $this->sessions[$index]['title'] = $trimmed;
                $this->sessions[$index]['has_custom_title'] = true;
                $this->sessions[$index]['updated_at'] = now()->toIso8601String();
                $found = true;
                break;
            }
        }

        if (! $found && $sessionId === $this->activeSessionId) {
            array_unshift($this->sessions, [
                'id' => $this->activeSessionId,
                'title' => $trimmed,
                'has_custom_title' => true,
                'mode' => $this->featureKey,
                'updated_at' => now()->toIso8601String(),
                'messages' => $this->chatHistory,
            ]);
            $this->sessions = array_slice($this->sessions, 0, 15);
        }

        $this->sessions = array_values($this->sessions);
        $this->persistSessions($user);

        $stored = session()->get($this->sessionsSessionKey($user), []);
        $this->sessions = is_array($stored) ? array_values($stored) : [];

        if ($sessionId === $this->activeSessionId) {
            $this->activeSessionTitle = $trimmed;
        }

        $this->dispatch('notify', type: 'success', message: __('ourtask.ai.session_renamed'));
    }

    public function deleteSession(string $sessionId): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $this->sessions = array_values(array_filter(
            $this->sessions,
            static fn (array $session): bool => ($session['id'] ?? '') !== $sessionId
        ));

        if ($sessionId === $this->activeSessionId) {
            if ($this->sessions !== []) {
                $first = $this->sessions[0];
                $this->activeSessionId = (string) $first['id'];
                $this->activeSessionTitle = (string) ($first['title'] ?? __('ourtask.ai.new_chat'));
                $this->chatHistory = is_array($first['messages'] ?? null) ? array_values($first['messages']) : [];

                $mode = (string) ($first['mode'] ?? '');
                if (AiFeature::tryFrom($mode) !== null) {
                    $this->featureKey = $mode;
                }
            } else {
                $this->activeSessionId = (string) Str::uuid();
                $this->activeSessionTitle = __('ourtask.ai.new_chat');
                $this->chatHistory = [];
                $this->lastPrompt = '';
                session()->put($this->chatClearedAtSessionKey($user), now()->toIso8601String());
            }
        }

        $this->persistSessions($user);
        $this->dispatch('notify', type: 'success', message: __('ourtask.ai.session_deleted'));
        $this->dispatch('ai-session-switched');
    }

    public function clearAllSessions(): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        session()->forget($this->sessionsSessionKey($user));
        session()->forget($this->activeSessionSessionKey($user));
        session()->put($this->chatClearedAtSessionKey($user), now()->toIso8601String());

        $this->sessions = [];
        $this->activeSessionId = (string) Str::uuid();
        $this->activeSessionTitle = __('ourtask.ai.new_chat');
        $this->chatHistory = [];
        $this->lastPrompt = '';

        $this->dispatch('notify', type: 'success', message: __('ourtask.ai.sessions_cleared'));
    }

    public function clearHistory(): void
    {
        $this->clearAllSessions();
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

        $modes = array_map(
            fn (AiMode $m): array => ['value' => $m->value, 'label' => $m->label()],
            AiMode::cases()
        );

        return view('livewire.ai.ai-workspace', [
            'quota' => $quotaService->quotaSummary($user),
            'drafts' => $drafts,
            'unlinkedDrafts' => $unlinkedDrafts,
            'rootTasks' => $taskViewService->allTasks($user)->whereNull('parent_task_id')->values(),
            'activeHabitsCount' => $habitService->listActive($user)->count(),
            'isPro' => $user->isPro(),
            'modes' => $modes,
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

    private function sessionsSessionKey(User $user): string
    {
        return "ai_chat_sessions_{$user->id}";
    }

    private function activeSessionSessionKey(User $user): string
    {
        return "ai_active_session_{$user->id}";
    }

    private function chatClearedAtSessionKey(User $user): string
    {
        return "ai_chat_cleared_at_{$user->id}";
    }

    private function initializeSessions(User $user): void
    {
        $stored = session()->get($this->sessionsSessionKey($user), []);
        $this->sessions = is_array($stored) ? array_values(array_slice($stored, 0, 15)) : [];

        $storedActiveId = session()->get($this->activeSessionSessionKey($user));
        $activeSession = is_string($storedActiveId)
            ? collect($this->sessions)->firstWhere('id', $storedActiveId)
            : null;

        if (! is_array($activeSession) && $this->sessions !== []) {
            $activeSession = $this->sessions[0];
        }

        if (is_array($activeSession)) {
            $this->activeSessionId = (string) $activeSession['id'];
            $this->activeSessionTitle = (string) ($activeSession['title'] ?? __('ourtask.ai.new_chat'));
            $this->chatHistory = is_array($activeSession['messages'] ?? null)
                ? array_values($activeSession['messages'])
                : [];

            $mode = (string) ($activeSession['mode'] ?? '');
            if (AiFeature::tryFrom($mode) !== null) {
                $this->featureKey = $mode;
            }

            return;
        }

        $this->activeSessionId = (string) Str::uuid();
        $this->activeSessionTitle = __('ourtask.ai.new_chat');
        $this->chatHistory = [];
    }

    private function persistSessions(User $user): void
    {
        $this->sessions = array_values(array_slice($this->sessions, 0, 15));
        session()->put($this->sessionsSessionKey($user), $this->sessions);

        if ($this->activeSessionId !== '') {
            session()->put($this->activeSessionSessionKey($user), $this->activeSessionId);
        }
    }

    private function syncActiveSessionMode(User $user): void
    {
        foreach ($this->sessions as $index => $session) {
            if (($session['id'] ?? '') === $this->activeSessionId) {
                $this->sessions[$index]['mode'] = $this->featureKey;
                $this->persistSessions($user);

                return;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function appendChatEntry(User $user, array $entry): void
    {
        $this->chatHistory[] = $entry;
        $this->chatHistory = array_slice($this->chatHistory, -30);

        if ($this->activeSessionId === '') {
            $this->activeSessionId = (string) Str::uuid();
        }

        $existingIndex = null;
        foreach ($this->sessions as $index => $session) {
            if (($session['id'] ?? '') === $this->activeSessionId) {
                $existingIndex = $index;
                break;
            }
        }

        if ($existingIndex === null) {
            $title = ($entry['role'] ?? '') === 'user'
                ? trim(mb_substr((string) ($entry['content'] ?? ''), 0, 45))
                : __('ourtask.ai.new_chat');
            if ($title === '') {
                $title = __('ourtask.ai.new_chat');
            }

            $sessionData = [
                'id' => $this->activeSessionId,
                'title' => $title,
                'has_custom_title' => false,
                'mode' => $this->featureKey,
                'updated_at' => now()->toIso8601String(),
                'messages' => $this->chatHistory,
            ];
            $this->activeSessionTitle = $title;
        } else {
            $sessionData = $this->sessions[$existingIndex];
            $hasCustomTitle = (bool) ($sessionData['has_custom_title'] ?? false);
            $wasEmpty = empty($sessionData['messages']);

            if (! $hasCustomTitle && $wasEmpty && ($entry['role'] ?? '') === 'user') {
                $autoTitle = trim(mb_substr((string) ($entry['content'] ?? ''), 0, 45));
                if ($autoTitle !== '') {
                    $sessionData['title'] = $autoTitle;
                    $this->activeSessionTitle = $autoTitle;
                }
            }

            $sessionData['mode'] = $this->featureKey;
            $sessionData['updated_at'] = now()->toIso8601String();
            $sessionData['messages'] = $this->chatHistory;
            unset($this->sessions[$existingIndex]);
        }

        array_unshift($this->sessions, $sessionData);
        $this->persistSessions($user);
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

        foreach ($this->sessions as $sessionIndex => $session) {
            $messages = is_array($session['messages'] ?? null) ? $session['messages'] : [];
            foreach ($messages as $msgIndex => $entry) {
                if (($entry['role'] ?? null) === 'assistant' && ($entry['draft_id'] ?? null) === $draftId) {
                    $this->sessions[$sessionIndex]['messages'][$msgIndex]['draft_status'] = $status;
                    if ($payload !== null) {
                        $this->sessions[$sessionIndex]['messages'][$msgIndex]['payload'] = $payload;
                    }
                    $updated = true;
                }
            }
        }

        if ($updated) {
            $this->persistSessions($user);
        }
    }
}
