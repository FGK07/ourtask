<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Ai\Agents\DailyPlannerAgent;
use App\Ai\Agents\GeneralChatAgent;
use App\Ai\Agents\HabitCoachAgent;
use App\Ai\Agents\ProductivityInsightsAgent;
use App\Ai\Agents\TaskAssistantAgent;
use App\Ai\Agents\TaskBreakdownAgent;
use App\Enums\AiDraftStatus;
use App\Enums\AiFeature;
use App\Enums\AiRequestStatus;
use App\Enums\HabitStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Exceptions\AiProviderException;
use App\Exceptions\AiQuotaExceededException;
use App\Models\AiActionDraft;
use App\Models\AiRequest;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\HabitService;
use App\Services\HabitStreakService;
use App\Services\TaskService;
use App\Services\TaskViewService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Throwable;

class AiGatewayService
{
    public function __construct(
        private readonly AiQuotaService $quotaService,
        private readonly TaskService $taskService,
        private readonly TaskViewService $taskViewService,
        private readonly HabitService $habitService,
        private readonly HabitStreakService $habitStreakService,
    ) {}

    /**
     * List active pending drafts for the user (excluding expired ones).
     *
     * @return Collection<int, AiActionDraft>
     */
    public function listPendingDrafts(User $user): Collection
    {
        return AiActionDraft::query()
            ->where('user_id', $user->id)
            ->where('status', AiDraftStatus::Pending)
            ->where('expires_at', '>', now())
            ->latest()
            ->get();
    }

    /**
     * Generate a staged AI action draft without mutating tasks or habits.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws AuthorizationException
     * @throws AiQuotaExceededException
     * @throws AiProviderException
     * @throws ValidationException
     */
    public function generateDraft(User $user, array $input): AiActionDraft
    {
        $feature = $input['feature_key'] instanceof AiFeature
            ? $input['feature_key']
            : AiFeature::from((string) $input['feature_key']);

        $this->assertFeatureEntitlement($user, $feature, $input);

        if (! $this->quotaService->hasRemainingQuota($user)) {
            $resetsAt = $this->quotaService->nextResetAt($user)->format('Y-m-d H:i T');

            throw new AiQuotaExceededException(
                __('ourtask.ai.quota_exceeded', ['reset_at' => $resetsAt]),
                $resetsAt,
            );
        }

        $locale = $user->locale?->value ?? 'id';
        $agent = $this->resolveAgent($feature, $locale);
        $prompt = $this->buildPrompt($user, $feature, $input);

        $startedAt = hrtime(true);

        try {
            $response = $agent->prompt($prompt);
        } catch (RateLimitedException $e) {
            $this->logRequest($user, $feature, AiRequestStatus::RateLimited, $startedAt, null, 'rate_limited');

            throw new AiProviderException(
                $this->formatProviderErrorMessage(__('ourtask.ai.provider_busy'), $e),
                429,
                $e,
            );
        } catch (ProviderConnectionException|ProviderOverloadedException|ConnectionException $e) {
            $this->logRequest($user, $feature, AiRequestStatus::Failed, $startedAt, null, 'provider_timeout');

            throw new AiProviderException(
                $this->formatProviderErrorMessage(__('ourtask.ai.provider_timeout'), $e),
                429,
                $e,
            );
        } catch (RequestException $e) {
            if ($this->isGeminiApiKeyMissing()) {
                $this->logRequest($user, $feature, AiRequestStatus::Failed, $startedAt, null, 'api_key_missing');

                throw new AiProviderException(__('ourtask.ai.api_key_missing'), 503, $e);
            }

            $httpStatus = $e->response?->status();
            $requestStatus = $httpStatus === 429 ? AiRequestStatus::RateLimited : AiRequestStatus::Failed;
            $errorCode = $httpStatus === 429 ? 'rate_limited' : 'http_'.($httpStatus ?? 'error');

            $this->logRequest($user, $feature, $requestStatus, $startedAt, null, $errorCode);

            throw new AiProviderException(
                $this->formatProviderErrorMessage(__('ourtask.ai.provider_busy'), $e),
                429,
                $e,
            );
        } catch (JsonException $e) {
            $this->logRequest($user, $feature, AiRequestStatus::InvalidOutput, $startedAt, null, 'invalid_output');

            throw new AiProviderException(
                $this->formatProviderErrorMessage(__('ourtask.ai.invalid_output'), $e),
                422,
                $e,
            );
        } catch (AiException $e) {
            if ($this->isGeminiApiKeyMissing()) {
                $this->logRequest($user, $feature, AiRequestStatus::Failed, $startedAt, null, 'api_key_missing');

                throw new AiProviderException(__('ourtask.ai.api_key_missing'), 503, $e);
            }

            $this->logRequest($user, $feature, AiRequestStatus::Failed, $startedAt, null, 'ai_error');

            throw new AiProviderException(
                $this->formatProviderErrorMessage(__('ourtask.ai.provider_busy'), $e),
                429,
                $e,
            );
        } catch (Throwable $e) {
            if ($this->isGeminiApiKeyMissing()) {
                $this->logRequest($user, $feature, AiRequestStatus::Failed, $startedAt, null, 'api_key_missing');

                throw new AiProviderException(__('ourtask.ai.api_key_missing'), 503, $e);
            }

            $this->logRequest($user, $feature, AiRequestStatus::Failed, $startedAt, null, 'unexpected_error');

            throw new AiProviderException(
                $this->formatProviderErrorMessage(__('ourtask.ai.provider_busy'), $e),
                429,
                $e,
            );
        }

        $structured = $response instanceof StructuredAgentResponse
            ? $response->structured
            : (is_array($response->toArray()) ? $response->toArray() : []);

        if (! $this->isValidStructuredOutput($feature, $structured)) {
            $this->logRequest($user, $feature, AiRequestStatus::InvalidOutput, $startedAt, $response, 'invalid_output');

            throw new AiProviderException(__('ourtask.ai.invalid_output'), 422);
        }

        $normalizedPayload = $this->normalizePayload($user, $feature, $structured, $input);

        $this->logRequest($user, $feature, AiRequestStatus::Success, $startedAt, $response, null);

        $provider = (string) config('ourtask.ai.default_provider', 'gemini');
        $model = (string) config('ourtask.ai.gemini_model', 'gemini-3.1-flash-lite');
        $this->quotaService->recordUsage($user, $feature->value, $provider, $model);

        $ttlHours = (int) config('ourtask.ai.draft_ttl_hours', 24);

        return $user->aiActionDrafts()->create([
            'feature_key' => $feature->value,
            'proposed_payload' => $normalizedPayload,
            'status' => AiDraftStatus::Pending,
            'resulting_entity_ids' => null,
            'expires_at' => now()->addHours($ttlHours),
        ]);
    }

    /**
     * Update a pending draft's proposed payload after user edits on the review card.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException
     */
    public function updateDraft(AiActionDraft $draft, array $payload): AiActionDraft
    {
        $this->assertDraftActionable($draft);

        $existing = $draft->proposed_payload ?? [];
        $merged = array_merge($existing, $payload);

        $draft->update([
            'proposed_payload' => $merged,
        ]);

        return $draft->refresh();
    }

    /**
     * Explicitly confirm a pending draft and apply its actions inside a DB transaction.
     *
     * @param  array<string, mixed>|null  $confirmedPayload
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function confirmDraft(User $user, AiActionDraft $draft, ?array $confirmedPayload = null): AiActionDraft
    {
        return DB::transaction(function () use ($user, $draft, $confirmedPayload): AiActionDraft {
            $lockedDraft = AiActionDraft::query()
                ->whereKey($draft->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertDraftActionable($lockedDraft);

            $payload = $confirmedPayload !== null
                ? array_merge($lockedDraft->proposed_payload ?? [], $confirmedPayload)
                : ($lockedDraft->proposed_payload ?? []);

            $feature = AiFeature::from($lockedDraft->feature_key);
            $resultingIds = $this->applyPayload($user, $feature, $payload);

            $lockedDraft->update([
                'proposed_payload' => $payload,
                'status' => AiDraftStatus::Confirmed,
                'resulting_entity_ids' => $resultingIds,
            ]);

            return $lockedDraft->refresh();
        });
    }

    /**
     * Discard a pending draft without touching tasks or habits.
     *
     * @throws ValidationException
     */
    public function discardDraft(AiActionDraft $draft): AiActionDraft
    {
        $this->assertDraftActionable($draft);

        $draft->update([
            'status' => AiDraftStatus::Discarded,
        ]);

        return $draft->refresh();
    }

    /**
     * Validate feature-specific entitlements before invoking the AI provider.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    private function assertFeatureEntitlement(User $user, AiFeature $feature, array $input): void
    {
        if ($feature === AiFeature::HabitCoach) {
            $hasActiveHabit = Habit::query()
                ->where('user_id', $user->id)
                ->where('status', HabitStatus::Active)
                ->exists();

            if (! $hasActiveHabit) {
                throw new AuthorizationException(__('ourtask.ai.habit_coach_requires_habit'));
            }
        }

        if ($feature === AiFeature::TaskBreakdown) {
            $taskId = $input['task_id'] ?? null;
            $task = $taskId ? Task::query()->where('user_id', $user->id)->find($taskId) : null;

            if (! $task) {
                throw ValidationException::withMessages([
                    'task_id' => __('ourtask.ai.task_not_found'),
                ]);
            }

            if ($task->parent_task_id !== null) {
                throw ValidationException::withMessages([
                    'task_id' => __('ourtask.ai.subtask_breakdown_forbidden'),
                ]);
            }
        }
    }

    /**
     * Ensure a draft is still pending and not expired.
     *
     * @throws ValidationException
     */
    private function assertDraftActionable(AiActionDraft $draft): void
    {
        if ($draft->status === AiDraftStatus::Pending && $draft->isExpired()) {
            $draft->update(['status' => AiDraftStatus::Expired]);
        }

        if ($draft->status !== AiDraftStatus::Pending) {
            throw ValidationException::withMessages([
                'draft' => __('ourtask.ai.draft_not_pending'),
            ]);
        }
    }

    private function resolveAgent(AiFeature $feature, string $locale): Agent
    {
        return match ($feature) {
            AiFeature::TaskAssistant => new TaskAssistantAgent($locale),
            AiFeature::TaskBreakdown => new TaskBreakdownAgent($locale),
            AiFeature::DailyPlanner => new DailyPlannerAgent($locale),
            AiFeature::Insights => new ProductivityInsightsAgent($locale),
            AiFeature::HabitCoach => new HabitCoachAgent($locale),
            AiFeature::Other => new GeneralChatAgent($locale),
        };
    }

    /**
     * Build a minimal, user-isolated prompt with <user_context>...</user_context> delimiter.
     *
     * @param  array<string, mixed>  $input
     */
    private function buildPrompt(User $user, AiFeature $feature, array $input): string
    {
        $userPrompt = $this->sanitizeContextText((string) ($input['prompt'] ?? ''));
        $context = $this->buildMinimalUserContext($user, $feature, $input);
        $encodedContext = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        return <<<PROMPT
        User request: {$userPrompt}

        <user_context>
        {$encodedContext}
        </user_context>
        PROMPT;
    }

    /**
     * Gather minimal, strictly user-owned context for the requested AI feature.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function buildMinimalUserContext(User $user, AiFeature $feature, array $input): array
    {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
        $localToday = CarbonImmutable::now($timezone)->toDateString();

        return match ($feature) {
            AiFeature::TaskAssistant => [
                'local_today' => $localToday,
                'timezone' => $timezone,
                'active_projects' => Project::query()
                    ->where('user_id', $user->id)
                    ->where('status', ProjectStatus::Active)
                    ->orderBy('name')
                    ->limit(20)
                    ->get(['id', 'name'])
                    ->map(fn (Project $p): array => [
                        'id' => $p->id,
                        'name' => $this->sanitizeContextText($p->name),
                    ])
                    ->all(),
            ],

            AiFeature::TaskBreakdown => (function () use ($user, $input, $localToday): array {
                $task = Task::query()
                    ->where('user_id', $user->id)
                    ->findOrFail($input['task_id']);

                return [
                    'local_today' => $localToday,
                    'target_task' => [
                        'id' => $task->id,
                        'title' => $this->sanitizeContextText($task->title),
                        'description' => $task->description ? $this->sanitizeContextText($task->description) : null,
                        'priority' => $task->priority->value,
                        'due_date' => $task->due_date?->toDateString(),
                    ],
                ];
            })(),

            AiFeature::DailyPlanner => (function () use ($user, $input, $localToday, $timezone): array {
                $todayData = $this->taskViewService->today($user);
                $tasks = $todayData['overdue']
                    ->merge($todayData['today'])
                    ->take(25)
                    ->map(fn (Task $t): array => [
                        'id' => $t->id,
                        'title' => $this->sanitizeContextText($t->title),
                        'priority' => $t->priority->value,
                        'due_date' => $t->due_date?->toDateString(),
                    ])
                    ->values()
                    ->all();

                return [
                    'local_today' => $localToday,
                    'timezone' => $timezone,
                    'work_hours' => (int) ($input['work_hours'] ?? 8),
                    'tasks' => $tasks,
                ];
            })(),

            AiFeature::Insights => (function () use ($user, $input, $localToday, $timezone): array {
                $dateTo = (string) ($input['date_to'] ?? $localToday);
                $dateFrom = (string) ($input['date_from'] ?? CarbonImmutable::parse($dateTo, $timezone)->subDays(6)->toDateString());

                $completedCount = Task::query()
                    ->where('user_id', $user->id)
                    ->where('status', TaskStatus::Completed)
                    ->whereBetween('updated_at', [
                        CarbonImmutable::parse($dateFrom, $timezone)->startOfDay()->utc(),
                        CarbonImmutable::parse($dateTo, $timezone)->endOfDay()->utc(),
                    ])
                    ->count();

                $openCount = Task::query()
                    ->where('user_id', $user->id)
                    ->where('status', '!=', TaskStatus::Completed)
                    ->count();

                $habitCheckIns = HabitLog::query()
                    ->where('user_id', $user->id)
                    ->whereBetween('scheduled_local_date', [$dateFrom, $dateTo])
                    ->count();

                $recentCompletedTitles = Task::query()
                    ->where('user_id', $user->id)
                    ->where('status', TaskStatus::Completed)
                    ->latest('completed_at')
                    ->limit(10)
                    ->pluck('title')
                    ->map(fn (string $title): string => $this->sanitizeContextText($title))
                    ->all();

                return [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'completed_tasks_count' => $completedCount,
                    'open_tasks_count' => $openCount,
                    'habit_check_ins_count' => $habitCheckIns,
                    'recent_completed_titles' => $recentCompletedTitles,
                ];
            })(),

            AiFeature::HabitCoach => (function () use ($user, $localToday): array {
                $habits = $this->habitService->listActive($user);

                return [
                    'local_today' => $localToday,
                    'active_habits' => $habits->map(function (Habit $habit) use ($localToday): array {
                        $streaks = $this->habitStreakService->calculateStreaks($habit, $localToday);

                        return [
                            'id' => $habit->id,
                            'name' => $this->sanitizeContextText($habit->name),
                            'frequency_type' => $habit->activeSchedule?->frequency_type->value ?? 'daily',
                            'current_streak' => $streaks['current_streak'],
                            'best_streak' => $streaks['best_streak'],
                        ];
                    })->all(),
                ];
            })(),

            AiFeature::Other => [
                'local_today' => $localToday,
                'timezone' => $timezone,
            ],
        };
    }

    /**
     * Strip <user_context> tags from user-supplied text to prevent delimiter breakout.
     */
    private function sanitizeContextText(string $text): string
    {
        return trim((string) str_ireplace(['<user_context>', '</user_context>'], '', $text));
    }

    /**
     * Validate that the structured output contains expected schema keys.
     *
     * @param  array<string, mixed>  $structured
     */
    private function isValidStructuredOutput(AiFeature $feature, array $structured): bool
    {
        if ($feature === AiFeature::Other) {
            $reply = $structured['reply'] ?? $structured['summary'] ?? null;

            return is_string($reply) && trim($reply) !== '';
        }

        if (! isset($structured['summary']) || ! is_string($structured['summary']) || trim($structured['summary']) === '') {
            return false;
        }

        return match ($feature) {
            AiFeature::TaskAssistant => isset($structured['tasks']) && is_array($structured['tasks']),
            AiFeature::TaskBreakdown => isset($structured['subtasks']) && is_array($structured['subtasks']),
            AiFeature::DailyPlanner => isset($structured['plan_items']) && is_array($structured['plan_items']),
            AiFeature::Insights => isset($structured['highlights']) && is_array($structured['highlights'])
                && isset($structured['recommendations']) && is_array($structured['recommendations']),
            AiFeature::HabitCoach => isset($structured['coaching_tips']) && is_array($structured['coaching_tips']),
        };
    }

    /**
     * Normalize structured output and attach safe server-side metadata.
     *
     * @param  array<string, mixed>  $structured
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalizePayload(User $user, AiFeature $feature, array $structured, array $input): array
    {
        $validProjectIds = Project::query()
            ->where('user_id', $user->id)
            ->pluck('id')
            ->all();

        if ($feature === AiFeature::TaskAssistant) {
            $structured['tasks'] = collect($structured['tasks'] ?? [])
                ->filter(fn ($item): bool => is_array($item) && filled($item['title'] ?? null))
                ->map(function (array $item) use ($validProjectIds): array {
                    $projectId = isset($item['project_id']) && in_array((int) $item['project_id'], $validProjectIds, true)
                        ? (int) $item['project_id']
                        : null;

                    return [
                        'title' => mb_substr((string) $item['title'], 0, 255),
                        'description' => isset($item['description']) ? (string) $item['description'] : null,
                        'priority' => $this->normalizePriority($item['priority'] ?? 'none'),
                        'due_date' => $this->normalizeDate($item['due_date'] ?? null),
                        'project_id' => $projectId,
                    ];
                })
                ->values()
                ->all();
        }

        if ($feature === AiFeature::TaskBreakdown) {
            $structured['parent_task_id'] = (int) $input['task_id'];
            $structured['subtasks'] = collect($structured['subtasks'] ?? [])
                ->filter(fn ($item): bool => is_array($item) && filled($item['title'] ?? null))
                ->map(fn (array $item): array => [
                    'title' => mb_substr((string) $item['title'], 0, 255),
                    'description' => isset($item['description']) ? (string) $item['description'] : null,
                    'priority' => $this->normalizePriority($item['priority'] ?? 'none'),
                    'due_date' => $this->normalizeDate($item['due_date'] ?? null),
                ])
                ->values()
                ->all();
        }

        if ($feature === AiFeature::Insights) {
            $structured['suggested_tasks'] = collect($structured['suggested_tasks'] ?? [])
                ->filter(fn ($item): bool => is_array($item) && filled($item['title'] ?? null))
                ->map(fn (array $item): array => [
                    'title' => mb_substr((string) $item['title'], 0, 255),
                    'priority' => $this->normalizePriority($item['priority'] ?? 'none'),
                ])
                ->values()
                ->all();
        }

        if ($feature === AiFeature::HabitCoach) {
            $structured['suggested_habits'] = collect($structured['suggested_habits'] ?? [])
                ->filter(fn ($item): bool => is_array($item) && filled($item['name'] ?? null))
                ->map(fn (array $item): array => [
                    'name' => mb_substr((string) $item['name'], 0, 150),
                    'description' => isset($item['description']) ? (string) $item['description'] : null,
                    'frequency_type' => in_array($item['frequency_type'] ?? 'daily', ['daily', 'weekdays'], true)
                        ? (string) $item['frequency_type']
                        : 'daily',
                ])
                ->values()
                ->all();
        }

        if ($feature === AiFeature::Other) {
            $structured['reply'] = trim((string) ($structured['reply'] ?? $structured['summary'] ?? ''));
            $structured['bullet_points'] = collect($structured['bullet_points'] ?? [])
                ->filter(fn ($point): bool => is_string($point) && trim($point) !== '')
                ->map(fn (string $point): string => trim($point))
                ->values()
                ->all();
        }

        return $structured;
    }

    /**
     * Apply confirmed draft payload to tasks/habits tables inside an active DB transaction.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, list<int>>
     */
    private function applyPayload(User $user, AiFeature $feature, array $payload): array
    {
        $taskIds = [];
        $habitIds = [];

        if ($feature === AiFeature::TaskAssistant) {
            foreach ($payload['tasks'] ?? [] as $item) {
                if (! is_array($item) || blank($item['title'] ?? null)) {
                    continue;
                }

                $task = $this->taskService->create($user, [
                    'title' => (string) $item['title'],
                    'description' => $item['description'] ?? null,
                    'priority' => $this->normalizePriority($item['priority'] ?? 'none'),
                    'due_date' => $this->normalizeDate($item['due_date'] ?? null),
                    'project_id' => $item['project_id'] ?? null,
                ]);
                $taskIds[] = $task->id;
            }
        }

        if ($feature === AiFeature::TaskBreakdown) {
            $parentTaskId = $payload['parent_task_id'] ?? null;

            foreach ($payload['subtasks'] ?? [] as $item) {
                if (! is_array($item) || blank($item['title'] ?? null)) {
                    continue;
                }

                $task = $this->taskService->create($user, [
                    'title' => (string) $item['title'],
                    'description' => $item['description'] ?? null,
                    'priority' => $this->normalizePriority($item['priority'] ?? 'none'),
                    'due_date' => $this->normalizeDate($item['due_date'] ?? null),
                    'parent_task_id' => $parentTaskId,
                ]);
                $taskIds[] = $task->id;
            }
        }

        if ($feature === AiFeature::DailyPlanner) {
            foreach ($payload['plan_items'] ?? [] as $item) {
                if (! is_array($item) || blank($item['title'] ?? null)) {
                    continue;
                }

                if (! empty($item['task_id'])) {
                    $existing = Task::query()->where('user_id', $user->id)->find($item['task_id']);
                    if ($existing) {
                        $this->taskService->update($existing, [
                            'priority' => $this->normalizePriority($item['priority'] ?? $existing->priority->value),
                        ]);
                        $taskIds[] = $existing->id;
                    }
                }
            }
        }

        if ($feature === AiFeature::Insights) {
            foreach ($payload['suggested_tasks'] ?? [] as $item) {
                if (! is_array($item) || blank($item['title'] ?? null)) {
                    continue;
                }

                $task = $this->taskService->create($user, [
                    'title' => (string) $item['title'],
                    'priority' => $this->normalizePriority($item['priority'] ?? 'none'),
                ]);
                $taskIds[] = $task->id;
            }
        }

        if ($feature === AiFeature::HabitCoach) {
            foreach ($payload['suggested_habits'] ?? [] as $item) {
                if (! is_array($item) || blank($item['name'] ?? null)) {
                    continue;
                }

                $habit = $this->habitService->create($user, [
                    'name' => (string) $item['name'],
                    'description' => $item['description'] ?? null,
                    'frequency_type' => $item['frequency_type'] ?? 'daily',
                    'weekdays' => ($item['frequency_type'] ?? 'daily') === 'weekdays' ? [1, 2, 3, 4, 5] : null,
                ]);
                $habitIds[] = $habit->id;
            }
        }

        return array_filter([
            'task_ids' => $taskIds,
            'habit_ids' => $habitIds,
        ], fn (array $ids): bool => $ids !== []);
    }

    private function normalizePriority(mixed $priority): string
    {
        $value = is_string($priority) ? strtolower($priority) : 'none';

        return TaskPriority::tryFrom($value)?->value ?? TaskPriority::None->value;
    }

    private function normalizeDate(mixed $date): ?string
    {
        if (! is_string($date) || trim($date) === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($date)) === 1) {
            return trim($date);
        }

        return null;
    }

    /**
     * Record AI request telemetry without storing raw prompt or response text.
     */
    private function logRequest(
        User $user,
        AiFeature $feature,
        AiRequestStatus $status,
        int $startedAtNs,
        mixed $response,
        ?string $errorCode,
    ): void {
        $latencyMs = (int) round((hrtime(true) - $startedAtNs) / 1_000_000);
        $promptTokens = null;
        $completionTokens = null;

        if ($response instanceof StructuredAgentResponse) {
            $promptTokens = $response->usage->promptTokens ?? null;
            $completionTokens = $response->usage->completionTokens ?? null;
        }

        $aiRequest = new AiRequest([
            'feature_key' => $feature->value,
            'status' => $status,
            'latency_ms' => max(0, $latencyMs),
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'error_code' => $errorCode,
            'created_at' => now(),
        ]);
        $aiRequest->user_id = $user->id;
        $aiRequest->save();
    }

    private function isGeminiApiKeyMissing(): bool
    {
        $aiKey = trim((string) config('ai.providers.gemini.key', ''));
        $servicesKey = trim((string) config('services.gemini.api_key', ''));

        return $aiKey === '' && $servicesKey === '';
    }

    /**
     * Append a sanitized Gemini API status/error summary in debug mode without ever leaking API keys.
     */
    private function formatProviderErrorMessage(string $baseMessage, Throwable $exception): string
    {
        if (! config('app.debug')) {
            return $baseMessage;
        }

        $summary = $this->extractProviderErrorSummary($exception);
        if ($summary === '') {
            return $baseMessage;
        }

        return "{$baseMessage} ({$summary})";
    }

    private function extractProviderErrorSummary(Throwable $exception): string
    {
        $requestException = match (true) {
            $exception instanceof RequestException => $exception,
            $exception->getPrevious() instanceof RequestException => $exception->getPrevious(),
            default => null,
        };

        if ($requestException instanceof RequestException && $requestException->response !== null) {
            $status = $requestException->response->status();
            $apiMessage = $requestException->response->json('error.message')
                ?? $requestException->response->json('0.error.message')
                ?? $requestException->getMessage();

            $raw = "HTTP {$status}: ".(is_string($apiMessage) ? $apiMessage : $requestException->getMessage());
        } else {
            $message = trim($exception->getMessage());
            $code = (int) $exception->getCode();
            $raw = $code > 0 && ! str_contains($message, (string) $code)
                ? "HTTP {$code}: {$message}"
                : $message;
        }

        return $this->sanitizeProviderErrorText($raw);
    }

    private function sanitizeProviderErrorText(string $text): string
    {
        $secrets = array_filter([
            trim((string) config('ai.providers.gemini.key', '')),
            trim((string) config('services.gemini.api_key', '')),
        ], static fn (string $secret): bool => $secret !== '');

        $sanitized = $text;
        foreach ($secrets as $secret) {
            $sanitized = str_replace($secret, '[REDACTED]', $sanitized);
        }

        $sanitized = (string) preg_replace('/([?&]key=)[^&\s]+/i', '$1[REDACTED]', $sanitized);
        $sanitized = trim((string) preg_replace('/\s+/', ' ', $sanitized));

        return Str::limit($sanitized, 220);
    }
}
