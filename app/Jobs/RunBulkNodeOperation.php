<?php

namespace App\Jobs;

use App\Data\Headscale\BulkItemResultData;
use App\Data\Headscale\NodeData;
use App\Enums\ActivityResult;
use App\Enums\BulkNodeAction;
use App\Exceptions\HeadscaleException;
use App\Services\ActivityLog;
use App\Services\Headscale\BulkOperationStore;
use App\Services\Headscale\HeadscaleClient;
use App\Services\Headscale\RouteApprovals;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * Runs one bulk action, recording every node's own outcome. It is never retried
 * because a repeat would run the action again on nodes that already succeeded.
 */
#[Tries(1)]
class RunBulkNodeOperation implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $nodeIds
     * @param  array<array-key, list<string>>  $routesByNode
     */
    public function __construct(
        public string $operationId,
        public BulkNodeAction $action,
        public array $nodeIds,
        public ?string $tag = null,
        public array $routesByNode = [],
        public ?string $actor = null,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(HeadscaleClient $headscale, BulkOperationStore $operations, ActivityLog $activity): void
    {
        $nodes = collect($headscale->listNodes(fresh: true))->keyBy('id');
        $presentIds = array_values(array_filter($this->nodeIds, fn (string $id): bool => $nodes->has($id)));

        $errors = match ($this->action) {
            BulkNodeAction::AddTag, BulkNodeAction::RemoveTag => $headscale->setTagsInBulk(
                $nodes->only($presentIds)->map(fn (NodeData $node): array => $this->tagsAfterChange($node))->all(),
            ),
            BulkNodeAction::Expire => $headscale->expireNodesInBulk($presentIds),
            BulkNodeAction::Delete => $headscale->deleteNodesInBulk($presentIds),
            BulkNodeAction::ApproveRoutes => $headscale->setApprovedRoutesInBulk(
                $nodes->only($presentIds)->map(
                    fn (NodeData $node): array => RouteApprovals::mergeApproved($node, $this->routesByNode[$node->id]),
                )->all(),
            ),
        };

        $results = array_map(fn (string $id): BulkItemResultData => new BulkItemResultData(
            nodeId: $id,
            nodeName: $nodes->get($id)->givenName ?? "Node {$id}",
            succeeded: $nodes->has($id) && ($errors[$id] ?? null) === null,
            message: $nodes->has($id) ? ($errors[$id] ?? null) : 'This device no longer exists.',
        ), $this->nodeIds);

        $operations->finish($this->operationId, $results);

        $failures = count(array_filter($results, fn (BulkItemResultData $result): bool => ! $result->succeeded));

        $activity->record(
            $this->action->activityAction(),
            summary: $this->summary(count($results), $failures),
            result: match ($failures) {
                0 => ActivityResult::Succeeded,
                count($results) => ActivityResult::Failed,
                default => ActivityResult::Partial,
            },
            actor: $this->actor,
        );
    }

    /**
     * Mark the whole operation as failed if it could not finish.
     */
    public function failed(?Throwable $exception): void
    {
        $message = $exception instanceof HeadscaleException ? $exception->userMessage() : 'The bulk action could not finish.';

        app(BulkOperationStore::class)->fail($this->operationId, $message);

        app(ActivityLog::class)->record(
            $this->action->activityAction(),
            summary: $this->summary(count($this->nodeIds), count($this->nodeIds)),
            result: ActivityResult::Failed,
            message: $message,
            actor: $this->actor,
        );
    }

    private function summary(int $total, int $failures): string
    {
        return collect([
            $total === 1 ? '1 device' : "{$total} devices",
            $this->tag,
            $failures > 0 ? "{$failures} failed" : null,
        ])->filter()->implode(', ');
    }

    /**
     * Build a node's complete tag list, because headscale replaces it whole.
     *
     * @return list<string>
     */
    private function tagsAfterChange(NodeData $node): array
    {
        $withoutTag = array_values(array_filter($node->tags, fn (string $tag): bool => $tag !== $this->tag));

        return $this->action === BulkNodeAction::AddTag ? [...$withoutTag, (string) $this->tag] : $withoutTag;
    }
}
