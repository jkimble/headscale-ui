<?php

namespace App\Http\Controllers;

use App\Enums\NodeExpiryAction;
use App\Exceptions\HeadscaleException;
use App\Http\Requests\Devices\DestroyDeviceRequest;
use App\Http\Requests\Devices\ExpireDeviceRequest;
use App\Http\Requests\Devices\RenameDeviceRequest;
use App\Http\Requests\Devices\UpdateDeviceRoutesRequest;
use App\Http\Requests\Devices\UpdateDeviceTagsRequest;
use App\Services\Headscale\BulkOperationStore;
use App\Services\Headscale\DeclaredTags;
use App\Services\Headscale\HeadscaleClient;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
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
        $this->reportingFailureOn('name', fn () => $this->headscale->renameNode($node, $request->string('name')->toString()));

        return $this->backWithSuccess('Device renamed.');
    }

    /**
     * Replace a device's tags.
     */
    public function updateTags(UpdateDeviceTagsRequest $request, string $node): RedirectResponse
    {
        /** @var list<string> $tags */
        $tags = $request->array('tags');

        $this->reportingFailureOn('tags', fn () => $this->headscale->setTags($node, $tags));

        return $this->backWithSuccess('Tags updated.');
    }

    /**
     * Replace a device's approved routes.
     */
    public function updateRoutes(UpdateDeviceRoutesRequest $request, string $node): RedirectResponse
    {
        /** @var list<string> $routes */
        $routes = $request->array('routes');

        $this->reportingFailureOn('routes', fn () => $this->headscale->setApprovedRoutes($node, $routes));

        return $this->backWithSuccess('Approved routes updated.');
    }

    /**
     * Log a device out, set its expiry, or disable expiry.
     */
    public function expire(ExpireDeviceRequest $request, string $node): RedirectResponse
    {
        $action = $request->enum('action', NodeExpiryAction::class);

        match ($action) {
            NodeExpiryAction::LogOutNow => $this->headscale->expireNode($node),
            NodeExpiryAction::SetDate => $this->headscale->expireNode($node, $request->date('expiry')),
            default => $this->headscale->expireNode($node, disableExpiry: true),
        };

        return $this->backWithSuccess(match ($action) {
            NodeExpiryAction::LogOutNow => 'Device logged out.',
            NodeExpiryAction::SetDate => 'Expiry updated.',
            default => 'Expiry disabled.',
        });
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

        $this->headscale->deleteNode($node);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$device->givenName} deleted."]);

        return to_route('devices.index');
    }

    /**
     * Show a headscale refusal beside the field it concerns.
     *
     * @param  Closure(): mixed  $mutation
     */
    private function reportingFailureOn(string $field, Closure $mutation): void
    {
        try {
            $mutation();
        } catch (HeadscaleException $exception) {
            throw ValidationException::withMessages([$field => $exception->userMessage()]);
        }
    }

    private function backWithSuccess(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
