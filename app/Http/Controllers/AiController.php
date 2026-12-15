<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\AiProviderException;
use App\Exceptions\AiQuotaExceededException;
use App\Http\Requests\Ai\GenerateAiDraftRequest;
use App\Http\Resources\AiActionDraftResource;
use App\Models\AiActionDraft;
use App\Models\Task;
use App\Services\Ai\AiGatewayService;
use App\Services\Ai\AiQuotaService;
use App\Services\HabitService;
use App\Services\TaskViewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiController extends Controller
{
    public function __construct(
        private readonly AiGatewayService $gatewayService,
        private readonly AiQuotaService $quotaService,
        private readonly TaskViewService $taskViewService,
        private readonly HabitService $habitService,
    ) {}

    /**
     * Display the OurTask AI Assistant workspace and pending drafts.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', AiActionDraft::class);

        $user = $request->user();
        $quota = $this->quotaService->quotaSummary($user);
        $drafts = $this->gatewayService->listPendingDrafts($user);

        if ($request->wantsJson()) {
            return response()->json([
                'quota' => $quota,
                'drafts' => AiActionDraftResource::collection($drafts),
            ]);
        }

        $rootTasks = $this->taskViewService->allTasks($user)
            ->filter(fn (Task $task): bool => $task->parent_task_id === null)
            ->values();

        $activeHabitsCount = $this->habitService->listActive($user)->count();

        return view('ai.index', [
            'quota' => $quota,
            'drafts' => $drafts,
            'rootTasks' => $rootTasks,
            'activeHabitsCount' => $activeHabitsCount,
        ]);
    }

    /**
     * Generate a staged AI action draft without mutating tasks or habits.
     */
    public function generate(GenerateAiDraftRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', AiActionDraft::class);

        try {
            $draft = $this->gatewayService->generateDraft($request->user(), $request->validated());
        } catch (AiQuotaExceededException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'resets_at' => $e->resetsAt,
                ], 429);
            }

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['ai' => $e->getMessage()]);
        } catch (AiProviderException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], $e->statusCode);
            }

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['ai' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => __('ourtask.ai.draft_created'),
                'draft' => new AiActionDraftResource($draft),
                'quota' => $this->quotaService->quotaSummary($request->user()),
            ], 201);
        }

        return redirect()
            ->route('ai.index')
            ->with('status', __('ourtask.ai.draft_created'));
    }
}
