<?php

namespace App\Http\Controllers;

use App\Concerns\RecordsActivity;
use App\Concerns\RespondsToHeadscale;
use App\Data\Headscale\AddressCoverageData;
use App\Data\Headscale\BackfillResultData;
use App\Data\Headscale\NodeData;
use App\Data\Headscale\UserData;
use App\Enums\ActivityAction;
use App\Services\Headscale\HeadscaleClient;
use App\Services\Headscale\HeadscaleStatusChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceController extends Controller
{
    use RecordsActivity, RespondsToHeadscale;

    private const string DEMO_USER = 'demo';

    /**
     * Demo devices, as their names and advertised routes.
     *
     * @var array<string, list<string>>
     */
    private const array DEMO_DEVICES = [
        'demo-laptop' => [],
        'demo-router' => ['10.99.0.0/24'],
        'demo-exit' => ['0.0.0.0/0', '::/0'],
    ];

    public function __construct(private readonly HeadscaleClient $headscale) {}

    /**
     * Show the server's health, the backfill and the demo data tools.
     */
    public function index(HeadscaleStatusChecker $status): Response
    {
        return Inertia::render('maintenance/index', [
            'status' => Inertia::defer(fn () => $status->check(), group: 'server'),
            'addressCoverage' => Inertia::defer(fn (): AddressCoverageData => $this->addressCoverage(), group: 'server', rescue: true),
            'canSeedDemoData' => $this->canSeedDemoData(),
        ]);
    }

    /**
     * Assign or remove IPs to match the server's prefixes. Headscale has no dry
     * run, so the changes can only be shown once they have been made.
     */
    public function backfill(): RedirectResponse
    {
        $result = $this->recording(
            ActivityAction::IpsBackfilled,
            null,
            fn (BackfillResultData $result): string => count($result->changes).' '.Str::plural('change', count($result->changes)),
            fn () => $this->headscale->backfillNodeIps(confirmed: true),
        );

        Inertia::flash('backfillChanges', $result->changes);

        return back();
    }

    /**
     * Add demo devices to the fake server.
     */
    public function seed(): RedirectResponse
    {
        abort_unless($this->canSeedDemoData(), 404);

        $this->recording(ActivityAction::DemoDataSeeded, null, count(self::DEMO_DEVICES).' devices', function (): void {
            $this->ensureDemoUserExists();

            foreach (self::DEMO_DEVICES as $name => $routes) {
                $this->headscale->debugCreateNode(self::DEMO_USER, 'hskey-authreq-'.Str::random(24), $name, $routes);
            }
        });

        return $this->backWithSuccess('Demo devices added.');
    }

    /**
     * Local development often points at the real server, so demo data also
     * needs the fake driver. It must never reach a real tailnet.
     */
    private function canSeedDemoData(): bool
    {
        return app()->environment('local') && config('headscale.driver') === 'fake';
    }

    private function ensureDemoUserExists(): void
    {
        $exists = array_any($this->headscale->listUsers(), fn (UserData $user): bool => $user->name === self::DEMO_USER);

        if (! $exists) {
            $this->headscale->createUser(self::DEMO_USER);
        }
    }

    private function addressCoverage(): AddressCoverageData
    {
        $nodes = $this->headscale->listNodes();

        return new AddressCoverageData(
            count($nodes),
            count(array_filter($nodes, fn (NodeData $node): bool => $node->ipv4 !== null)),
            count(array_filter($nodes, fn (NodeData $node): bool => $node->ipv6 !== null)),
        );
    }
}
