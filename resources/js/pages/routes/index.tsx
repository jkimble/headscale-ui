import { Head, usePage } from '@inertiajs/react';
import { useBackgroundPoll } from '@/hooks/use-background-poll';
import { useState } from 'react';
import RouteController from '@/actions/App/Http/Controllers/RouteController';
import { BulkOperationStatus } from '@/components/devices/bulk-operation-status';
import { ApprovedRoutes } from '@/components/routes/approved-routes';
import { ExitNodes } from '@/components/routes/exit-nodes';
import { PendingRoutes } from '@/components/routes/pending-routes';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';

type Tab = 'pending' | 'approved' | 'exit';

type Props = {
    overview?: App.Data.Headscale.RouteOverviewData;
    bulkOperation: App.Data.Headscale.BulkOperationData | null;
};

export default function RoutesIndex({ overview, bulkOperation }: Props) {
    const page = usePage();
    const [tab, setTab] = useState<Tab>('pending');
    const lastUpdateFailed = page.rescuedProps?.includes('overview') ?? false;

    useBackgroundPoll(page.props.headscale?.pollMs ?? 8000, {
        only: ['overview', 'bulkOperation'],
    });

    const pendingExitNodes =
        overview?.exitNodes.filter(
            (node) => !node.enabled && node.routes.length > 0,
        ).length ?? 0;

    const tabs: { id: Tab; label: string; count?: number }[] = [
        { id: 'pending', label: 'Pending', count: overview?.pending.length },
        { id: 'approved', label: 'Approved', count: overview?.approved.length },
        { id: 'exit', label: 'Exit nodes', count: overview?.exitNodes.length },
    ];

    return (
        <>
            <Head title="Routes" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex items-baseline justify-between gap-4">
                    <h1 className="text-2xl font-semibold">Routes</h1>
                    {overview && lastUpdateFailed && (
                        <p className="text-xs text-muted-foreground">
                            Could not refresh. Showing the last list.
                        </p>
                    )}
                </div>

                {bulkOperation && (
                    <BulkOperationStatus
                        operation={bulkOperation}
                        dismissUrl={RouteController.index().url}
                    />
                )}

                <div
                    role="tablist"
                    aria-label="Route views"
                    className="flex gap-1 border-b border-border/70"
                >
                    {tabs.map(({ id, label, count }) => (
                        <button
                            key={id}
                            type="button"
                            role="tab"
                            aria-selected={tab === id}
                            onClick={() => setTab(id)}
                            className={cn(
                                '-mb-px border-b-2 px-3 py-2 text-sm font-medium',
                                tab === id
                                    ? 'border-primary text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {label}
                            {count !== undefined && ` (${count})`}
                        </button>
                    ))}
                </div>

                {overview ? (
                    <div role="tabpanel">
                        {tab === 'pending' && (
                            <PendingRoutes
                                entries={overview.pending}
                                pendingExitNodes={pendingExitNodes}
                            />
                        )}
                        {tab === 'approved' && (
                            <ApprovedRoutes entries={overview.approved} />
                        )}
                        {tab === 'exit' && (
                            <ExitNodes nodes={overview.exitNodes} />
                        )}
                    </div>
                ) : lastUpdateFailed ? (
                    <p className="rounded-xl border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive">
                        Could not load routes from headscale. The status at the
                        top of the page has the reason.
                    </p>
                ) : (
                    <div className="space-y-2">
                        <Skeleton className="h-10 w-full" />
                        <Skeleton className="h-10 w-full" />
                    </div>
                )}
            </div>
        </>
    );
}

RoutesIndex.layout = {
    breadcrumbs: [{ title: 'Routes', href: RouteController.index() }],
};
