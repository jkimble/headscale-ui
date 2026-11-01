<?php

namespace App\Jobs;

use App\Data\Headscale\BulkItemResultData;
use App\Data\Headscale\NodeData;
use App\Enums\BulkNodeAction;
use App\Exceptions\HeadscaleException;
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
    ) {}

    /**
     * Execute the job.
     */
    public function handle(HeadscaleClient $headscale, BulkOperationStore $operations): void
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
    }

    /**
     * Mark the whole operation as failed if it could not finish.
     */
    public function failed(?Throwable $exception): void
    {
        app(BulkOperationStore::class)->fail(
            $this->operationId,
            $exception instanceof HeadscaleException ? $exception->userMessage() : 'The bulk action could not finish.',
        );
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
