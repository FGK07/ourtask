<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiMode;
use App\Models\AiActionDraft;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AiAssistantService
{
    public function __construct(
        private readonly AiGatewayService $gatewayService,
        private readonly AiContextBuilder $contextBuilder,
        private readonly AiActionExecutor $actionExecutor,
    ) {}

    /**
     * List non-archived conversations for the user ordered by most recently updated.
     *
     * @return Collection<int, AiConversation>
     */
    public function listConversations(User $user): Collection
    {
        return AiConversation::query()
            ->where('user_id', $user->id)
            ->where('is_archived', false)
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * Create a new AI conversation.
     */
    public function createConversation(User $user, AiMode $mode = AiMode::Chat, ?string $title = null): AiConversation
    {
        $conversation = new AiConversation([
            'title' => $title ?: __('ourtask.ai.new_chat'),
            'mode' => $mode,
            'is_archived' => false,
        ]);
        $conversation->user_id = $user->id;
        $conversation->save();

        return $conversation->refresh();
    }

    /**
     * Delete a conversation and its messages.
     */
    public function deleteConversation(AiConversation $conversation): void
    {
        DB::transaction(function () use ($conversation): void {
            $conversation->delete();
        });
    }

    /**
     * Send a prompt in a conversation, store user + assistant messages, and stage suggested actions.
     */
    public function sendMessage(
        User $user,
        AiConversation $conversation,
        string $prompt,
        AiMode $mode,
        bool $useContext = true,
        ?int $taskId = null,
    ): AiMessage {
        $userMessage = new AiMessage([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $prompt,
            'status' => 'completed',
        ]);
        $userMessage->user_id = $user->id;
        $userMessage->save();

        if ($conversation->title === __('ourtask.ai.new_chat') && trim($prompt) !== '') {
            $conversation->title = Str::limit(trim($prompt), 48, '...');
            $conversation->mode = $mode;
            $conversation->save();
        }

        $context = $this->contextBuilder->buildContext($user, $mode, $useContext);
        $guardrails = $this->contextBuilder->buildSystemGuardrails($user, $mode, $context);

        $draft = $this->gatewayService->generateDraft($user, [
            'feature_key' => $mode->toAiFeature()->value,
            'prompt' => $prompt."\n\n".$guardrails,
            'task_id' => $taskId,
        ]);

        $suggestedActions = $this->extractSuggestedActions($draft);
        $content = $this->formatDraftContent($draft);

        $assistantMessage = new AiMessage([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $content,
            'suggested_actions' => $suggestedActions !== [] ? $suggestedActions : null,
            'actions_status' => $suggestedActions !== [] ? 'pending' : null,
            'tokens_used' => 0,
            'status' => 'completed',
            'draft_id' => $draft->id,
        ]);
        $assistantMessage->user_id = $user->id;
        $assistantMessage->save();

        $conversation->touch();

        return $assistantMessage->refresh();
    }

    /**
     * Record user feedback ('up', 'down', or null) on an assistant message.
     */
    public function setFeedback(AiMessage $message, ?string $feedback): AiMessage
    {
        $message->feedback = in_array($feedback, ['up', 'down'], true) ? $feedback : null;
        $message->save();

        return $message->refresh();
    }

    /**
     * Extract normalized suggested actions from an AiActionDraft payload.
     *
     * @return list<array<string, mixed>>
     */
    private function extractSuggestedActions(AiActionDraft $draft): array
    {
        $payload = is_array($draft->proposed_payload) ? $draft->proposed_payload : [];
        $actions = [];

        if (! empty($payload['tasks']) && is_array($payload['tasks'])) {
            foreach ($payload['tasks'] as $task) {
                if (is_array($task)) {
                    $actions[] = [
                        'type' => 'create_task',
                        'label' => (string) ($task['title'] ?? 'Task'),
                        'data' => $task,
                    ];
                }
            }
        }

        if (! empty($payload['subtasks']) && is_array($payload['subtasks'])) {
            foreach ($payload['subtasks'] as $sub) {
                if (is_array($sub)) {
                    $actions[] = [
                        'type' => 'create_task',
                        'label' => (string) ($sub['title'] ?? 'Subtask'),
                        'data' => $sub,
                    ];
                }
            }
        }

        if (! empty($payload['habits']) && is_array($payload['habits'])) {
            foreach ($payload['habits'] as $habit) {
                if (is_array($habit)) {
                    $actions[] = [
                        'type' => 'create_habit',
                        'label' => (string) ($habit['name'] ?? $habit['title'] ?? 'Habit'),
                        'data' => $habit,
                    ];
                }
            }
        }

        return $actions;
    }

    /**
     * Format readable assistant text from an AiActionDraft.
     */
    private function formatDraftContent(AiActionDraft $draft): string
    {
        $payload = is_array($draft->proposed_payload) ? $draft->proposed_payload : [];
        $parts = [];

        if (! empty($draft->summary)) {
            $parts[] = (string) $draft->summary;
        }
        if (! empty($payload['reply'])) {
            $parts[] = (string) $payload['reply'];
        }
        if (! empty($payload['insights']) && is_array($payload['insights'])) {
            foreach ($payload['insights'] as $line) {
                if (is_string($line)) {
                    $parts[] = '- '.$line;
                }
            }
        }

        return trim(implode("\n\n", array_filter($parts))) ?: __('ourtask.ai.draft_ready');
    }
}
