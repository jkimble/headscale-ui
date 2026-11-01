<?php

namespace App\Http\Controllers;

use App\Enums\BulkNodeAction;
use App\Http\Requests\Devices\BulkDestroyDeviceRequest;
use App\Http\Requests\Devices\BulkDeviceRequest;
use App\Http\Requests\Devices\BulkUpdateDeviceTagsRequest;
use App\Jobs\RunBulkNodeOperation;
use App\Services\Headscale\BulkOperationStore;
use Illuminate\Http\RedirectResponse;

class DeviceBulkController extends Controller
{
    public function __construct(private readonly BulkOperationStore $operations) {}

    /**
     * Add a tag to, or remove a tag from, the selected devices.
     */
    public function updateTags(BulkUpdateDeviceTagsRequest $request): RedirectResponse
    {
        return $this->queue(
            $request->enum('action', BulkNodeAction::class),
            $request->array('nodeIds'),
            $request->string('tag')->toString(),
        );
    }

    /**
     * Log out the selected devices.
     */
    public function expire(BulkDeviceRequest $request): RedirectResponse
    {
        return $this->queue(BulkNodeAction::Expire, $request->array('nodeIds'));
    }

    /**
     * Delete the selected devices.
     */
    public function destroy(BulkDestroyDeviceRequest $request): RedirectResponse
    {
        return $this->queue(BulkNodeAction::Delete, $request->array('nodeIds'));
    }

    /**
     * Queue the action and return to the table, which tracks its progress.
     *
     * @param  array<array-key, mixed>  $nodeIds
     */
    private function queue(BulkNodeAction $action, array $nodeIds, ?string $tag = null): RedirectResponse
    {
        /** @var list<string> $ids */
        $ids = array_values($nodeIds);

        $operation = $this->operations->create($action, count($ids));

        RunBulkNodeOperation::dispatch($operation->id, $action, $ids, $tag, actor: auth()->user()?->name);

        return to_route('devices.index', ['bulk' => $operation->id]);
    }
}
