<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Ai\ConfirmAiDraftRequest;
use App\Http\Requests\Ai\UpdateAiDraftRequest;
use App\Http\Resources\AiActionDraftResource;
use App\Models\AiActionDraft;
use App\Services\Ai\AiGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AiDraftController extends Controller
{
    public function __construct(
        private readonly AiGatewayService $gatewayService,
    ) {}

    /**
     * Show a single AI action draft owned by the authenticated user.
     */
    public function show(Request $request, AiActionDraft $draft): JsonResponse
    {
        $this->authorize('view', $draft);

        return response()->json([
            'draft' => new AiActionDraftResource($draft),
        ]);
    }

    /**
     * Update a pending AI action draft before confirmation.
     */
    public function update(UpdateAiDraftRequest $request, AiActionDraft $draft): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $draft);

        $updated = $this->gatewayService->updateDraft($draft, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => __('ourtask.ai.draft_updated'),
                'draft' => new AiActionDraftResource($updated),
            ]);
        }

        return redirect()
            ->route('ai.index')
            ->with('status', __('ourtask.ai.draft_updated'));
    }

    /**
     * Confirm a pending AI action draft and execute its writes inside a transaction.
     */
    public function confirm(ConfirmAiDraftRequest $request, AiActionDraft $draft): RedirectResponse|JsonResponse
    {
        $this->authorize('confirm', $draft);

        $validated = $request->validated();
        $confirmed = $this->gatewayService->confirmDraft(
            $request->user(),
            $draft,
            $validated !== [] ? $validated : null,
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => __('ourtask.ai.draft_confirmed'),
                'draft' => new AiActionDraftResource($confirmed),
            ]);
        }

        return redirect()
            ->route('ai.index')
            ->with('status', __('ourtask.ai.draft_confirmed'));
    }

    /**
     * Discard a pending AI action draft without touching tasks or habits.
     */
    public function discard(Request $request, AiActionDraft $draft): RedirectResponse|JsonResponse
    {
        $this->authorize('discard', $draft);

        $discarded = $this->gatewayService->discardDraft($draft);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => __('ourtask.ai.draft_discarded'),
                'draft' => new AiActionDraftResource($discarded),
            ]);
        }

        return redirect()
            ->route('ai.index')
            ->with('status', __('ourtask.ai.draft_discarded'));
    }
}
