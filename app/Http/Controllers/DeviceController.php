<?php

namespace App\Http\Controllers;

use App\Concerns\RecordsActivity;
use App\Concerns\RespondsToHeadscale;
use App\Enums\ActivityAction;
use App\Enums\NodeExpiryAction;
use App\Http\Requests\Devices\DestroyDeviceRequest;
use App\Http\Requests\Devices\ExpireDeviceRequest;
use App\Http\Requests\Devices\RenameDeviceRequest;
use App\Http\Requests\Devices\UpdateDeviceRoutesRequest;
use App\Http\Requests\Devices\UpdateDeviceTagsRequest;
use App\Services\Headscale\BulkOperationStore;
use App\Services\Headscale\DeclaredTags;
use App\Services\Headscale\HeadscaleClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    use RecordsActivity, RespondsToHeadscale;

    public function __construct(private readonly HeadscaleClient $headscale) {}

    /**
     * Show the devices table.
     */
    public function index(Request $request, BulkOperationStore $operations, DeclaredTags $declaredTags): Response
    {
        $operationId = $request->string('bulk')->toString();

        return Inertia::render('devices/index', [
            'nodes' => Inertia::defer(fn (): array => $this->headscale->listNodes(), rescue: true),
            'tagCatalog' => Inertia::defer(fn () => $declaredTags->load(), group: 'tags'),
            'bulkOperation' => fn () => Str::isUuid($operationId) ? $operations->find($operationId) : null,
        ]);
    }

    /**
     * Show a single device.
     */
    public function show(string $node, DeclaredTags $declaredTags): Response
    {
        return Inertia::render('devices/show', [
            'node' => $this->headscale->getNode($node),
            'tagCatalog' => Inertia::defer(fn () => $declaredTags->load(), group: 'tags'),
        ]);
    }

    /**
     * Rename a device.
     */
    public function rename(RenameDeviceRequest $request, string $node): RedirectResponse
    {
        $name = $request->string('name')->toString();

        $this->reportingFailureOn('name', fn () => $this->recording(
            ActivityAction::DeviceRenamed,
            $node,
            "Renamed to {$name}",
            fn () => $this->headscale->renameNode($node, $name),
        ));

        return $this->backWithSuccess('Device renamed.');
    }

    /**
     * Replace a device's tags.
     */
    public function updateTags(UpdateDeviceTagsRequest $request, string $node): RedirectResponse
    {
        /** @var list<string> $tags */
        $tags = $request->array('tags');

        $this->reportingFailureOn('tags', fn () => $this->recording(
            ActivityAction::DeviceTagsUpdated,
            $node,
            $tags === [] ? 'No tags' : implode(', ', $tags),
            fn () => $this->headscale->setTags($node, $tags),
        ));

        return $this->backWithSuccess('Tags updated.');
    }

    /**
     * Replace a device's approved routes.
     */
    public function updateRoutes(UpdateDeviceRoutesRequest $request, string $node): RedirectResponse
    {
        /** @var list<string> $routes */
        $routes = $request->array('routes');

        $this->reportingFailureOn('routes', fn () => $this->recording(
            ActivityAction::DeviceRoutesUpdated,
            $node,
            $routes === [] ? 'No routes' : implode(', ', $routes),
            fn () => $this->headscale->setApprovedRoutes($node, $routes),
        ));

        return $this->backWithSuccess('Approved routes updated.');
    }

    /**
     * Log a device out, set its expiry, or disable expiry.
     */
    public function expire(ExpireDeviceRequest $request, string $node): RedirectResponse
    {
        $action = $request->enum('action', NodeExpiryAction::class);

        $outcome = match ($action) {
            NodeExpiryAction::LogOutNow => 'Device logged out.',
            NodeExpiryAction::SetDate => 'Expiry updated.',
            default => 'Expiry disabled.',
        };

        $this->recording(ActivityAction::DeviceExpiryChanged, $node, $outcome, fn () => match ($action) {
            NodeExpiryAction::LogOutNow => $this->headscale->expireNode($node),
            NodeExpiryAction::SetDate => $this->headscale->expireNode($node, $request->date('expiry')),
            default => $this->headscale->expireNode($node, disableExpiry: true),
        });

        return $this->backWithSuccess($outcome);
    }

    /**
     * Delete a device after checking the typed confirmation.
     */
    public function destroy(DestroyDeviceRequest $request, string $node): RedirectResponse
    {
        $device = $this->headscale->getNode($node);

        if ($request->string('confirmation')->toString() !== $device->givenName) {
            throw ValidationException::withMessages([
                'confirmation' => "Type {$device->givenName} to confirm.",
            ]);
        }

        $this->recording(ActivityAction::DeviceDeleted, $node, $device->givenName, fn () => $this->headscale->deleteNode($node));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$device->givenName} deleted."]);

        return to_route('devices.index');
    }
}
