<?php

namespace App\Http\Controllers;

use App\Concerns\RecordsActivity;
use App\Concerns\RespondsToHeadscale;
use App\Enums\ActivityAction;
use App\Enums\BulkNodeAction;
use App\Http\Requests\Routes\BulkApproveRoutesRequest;
use App\Http\Requests\Routes\RouteChangeRequest;
use App\Http\Requests\Routes\SetExitNodeRequest;
use App\Jobs\RunBulkNodeOperation;
use App\Services\Headscale\BulkOperationStore;
use App\Services\Headscale\RouteApprovals;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RouteController extends Controller
{
    use RecordsActivity, RespondsToHeadscale;

    public function __construct(private readonly RouteApprovals $approvals) {}

    /**
     * Show the route approval queue, approved routes and exit nodes.
     */
    public function index(Request $request, BulkOperationStore $operations): Response
    {
        $operationId = $request->string('bulk')->toString();

        return Inertia::render('routes/index', [
            'overview' => Inertia::defer(fn () => $this->approvals->overview(), rescue: true),
            'bulkOperation' => fn () => Str::isUuid($operationId) ? $operations->find($operationId) : null,
        ]);
    }

    /**
     * Approve one route on one device.
     */
    public function approve(RouteChangeRequest $request): RedirectResponse
    {
        $nodeId = $request->string('nodeId')->toString();
        $route = $request->string('route')->toString();

        $this->recording(ActivityAction::RouteApproved, $nodeId, $route, fn () => $this->approvals->approve($nodeId, $route));

        return $this->backWithSuccess('Route approved.');
    }

    /**
     * Revoke one approved route from one device.
     */
    public function revoke(RouteChangeRequest $request): RedirectResponse
    {
        $nodeId = $request->string('nodeId')->toString();
        $route = $request->string('route')->toString();

        $this->recording(ActivityAction::RouteRevoked, $nodeId, $route, fn () => $this->approvals->revoke($nodeId, $route));

        return $this->backWithSuccess('Route revoked.');
    }

    /**
     * Approve many routes in the queue, which tracks each device's outcome.
     */
    public function approveMany(BulkApproveRoutesRequest $request, BulkOperationStore $operations): RedirectResponse
    {
        $routesByNode = $request->routesByNode();

        /** @var list<string> $nodeIds */
        $nodeIds = array_map(strval(...), array_keys($routesByNode));

        $operation = $operations->create(BulkNodeAction::ApproveRoutes, count($nodeIds));

        RunBulkNodeOperation::dispatch(
            $operation->id,
            BulkNodeAction::ApproveRoutes,
            $nodeIds,
            routesByNode: $routesByNode,
            actor: $request->user()?->name,
        );

        return to_route('routes.index', ['bulk' => $operation->id]);
    }

    /**
     * Turn a device's exit node routes on or off.
     */
    public function setExitNode(SetExitNodeRequest $request, string $node): RedirectResponse
    {
        $enabled = $request->boolean('enabled');

        $this->recording(
            ActivityAction::ExitNodeChanged,
            $node,
            $enabled ? 'Turned on' : 'Turned off',
            fn () => $this->approvals->setExitNode($node, $enabled),
        );

        return $this->backWithSuccess($enabled ? 'Exit node turned on.' : 'Exit node turned off.');
    }
}
