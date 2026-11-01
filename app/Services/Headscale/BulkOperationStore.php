<?php

namespace App\Services\Headscale;

use App\Data\Headscale\BulkItemResultData;
use App\Data\Headscale\BulkOperationData;
use App\Enums\BulkNodeAction;
use App\Enums\BulkOperationStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Tracks queued bulk actions so that the page can show each item's outcome.
 */
class BulkOperationStore
{
    private const int RETENTION_SECONDS = 3600;

    public function create(BulkNodeAction $action, int $total): BulkOperationData
    {
        $operation = new BulkOperationData((string) Str::uuid(), $action->label(), $total);

        $this->save($operation);

        return $operation;
    }

    public function find(string $id): ?BulkOperationData
    {
        $operation = Cache::get($this->cacheKey($id));

        return $operation === null ? null : BulkOperationData::from($operation);
    }

    /**
     * @param  list<BulkItemResultData>  $results
     */
    public function finish(string $id, array $results): void
    {
        $operation = $this->find($id);

        if ($operation === null) {
            return;
        }

        $operation->status = BulkOperationStatus::Finished;
        $operation->results = $results;

        $this->save($operation);
    }

    public function fail(string $id, string $message): void
    {
        $operation = $this->find($id);

        if ($operation === null) {
            return;
        }

        $operation->status = BulkOperationStatus::Failed;
        $operation->failureMessage = $message;

        $this->save($operation);
    }

    private function save(BulkOperationData $operation): void
    {
        Cache::put($this->cacheKey($operation->id), $operation->toArray(), self::RETENTION_SECONDS);
    }

    private function cacheKey(string $id): string
    {
        return "bulk-operation:{$id}";
    }
}
