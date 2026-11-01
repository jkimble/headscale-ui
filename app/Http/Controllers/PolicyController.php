<?php

namespace App\Http\Controllers;

use App\Concerns\RecordsActivity;
use App\Concerns\RespondsToHeadscale;
use App\Data\Headscale\PolicyAnalysisData;
use App\Data\Headscale\PolicyCheckData;
use App\Data\Headscale\PolicySnapshotData;
use App\Enums\ActivityAction;
use App\Exceptions\HeadscaleException;
use App\Http\Requests\Policy\CheckPolicyRequest;
use App\Http\Requests\Policy\UpdatePolicyRequest;
use App\Services\Headscale\HeadscaleClient;
use App\Services\Headscale\PolicyAnalyzer;
use App\Services\Headscale\PolicyHistory;
use App\Services\Headscale\PolicyState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use JsonException;

class PolicyController extends Controller
{
    use RecordsActivity, RespondsToHeadscale;

    public function __construct(
        private readonly HeadscaleClient $headscale,
        private readonly PolicyState $policyState,
        private readonly PolicyAnalyzer $analyzer,
        private readonly PolicyHistory $history,
    ) {}

    /**
     * Show the policy editor, its structured view and its history.
     */
    public function index(): Response
    {
        return Inertia::render('policy/index', [
            'policy' => Inertia::defer(fn (): PolicySnapshotData => $this->snapshot(), group: 'policy', rescue: true),
            'analysis' => Inertia::defer(fn (): ?PolicyAnalysisData => $this->analysis(), group: 'policy', rescue: true),
            'versions' => fn (): array => $this->history->recent(),
        ]);
    }

    /**
     * Ask headscale whether a draft is valid, without saving it. Warnings cover
     * what headscale's own check lets through.
     */
    public function check(CheckPolicyRequest $request): JsonResponse
    {
        $body = $request->string('body')->toString();

        try {
            $this->headscale->checkPolicy($body);
        } catch (HeadscaleException $exception) {
            return response()->json(PolicyCheckData::rejected($exception->userMessage())->toArray());
        }

        return response()->json((new PolicyCheckData(true, warnings: $this->warningsFor($body)))->toArray());
    }

    /**
     * Save a policy, refusing to overwrite a change made since the editor
     * loaded. The server's copy joins the history first so nothing is lost.
     */
    public function update(UpdatePolicyRequest $request): RedirectResponse
    {
        $body = $request->string('body')->toString();
        $current = $this->policyState->load();

        if (! $current->isEditable) {
            throw ValidationException::withMessages([
                'body' => 'Headscale reads this policy from a file, so it can only be changed on the server.',
            ]);
        }

        if ($current->updatedAt !== $request->input('baseUpdatedAt')) {
            throw ValidationException::withMessages([
                'baseUpdatedAt' => 'The policy changed on the server after you opened it. Review the changes again before saving.',
            ]);
        }

        $this->reportingFailureOn('body', fn () => $this->recording(
            ActivityAction::PolicySaved,
            null,
            $request->filled('note') ? $request->string('note')->toString() : null,
            function () use ($body, $current): void {
                $this->headscale->checkPolicy($body);
                $this->history->preserve($current->body);
                $this->headscale->setPolicy($body);
            },
        ));

        $this->history->record($body, (string) $request->user()?->name, $request->input('note'));

        return $this->backWithSuccess('Policy saved.');
    }

    private function snapshot(): PolicySnapshotData
    {
        return once(fn (): PolicySnapshotData => $this->policyState->load());
    }

    private function analysis(): ?PolicyAnalysisData
    {
        $body = $this->snapshot()->body;

        if ($body === '') {
            return null;
        }

        try {
            return $this->analyzer->analyze($body, $this->headscale->listNodes(), $this->headscale->listUsers());
        } catch (JsonException) {
            return null;
        }
    }

    /**
     * @return list<string>
     */
    private function warningsFor(string $body): array
    {
        try {
            return $this->analyzer->analyze($body, $this->headscale->listNodes(), $this->headscale->listUsers())->warnings;
        } catch (HeadscaleException|JsonException) {
            return [];
        }
    }
}
