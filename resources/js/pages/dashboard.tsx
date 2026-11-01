import { Deferred, Head } from '@inertiajs/react';
import { Skeleton } from '@/components/ui/skeleton';
import { dashboard } from '@/routes';

type Props = {
    nodes?: App.Data.Headscale.NodeData[];
};

function NodesSkeleton() {
    return (
        <div className="space-y-2">
            <Skeleton className="h-10 w-full" />
            <Skeleton className="h-10 w-full" />
            <Skeleton className="h-10 w-full" />
        </div>
    );
}

function NodesTable({ nodes }: { nodes: App.Data.Headscale.NodeData[] }) {
    if (nodes.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No nodes are registered on this headscale server yet.
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table className="w-full text-left text-sm">
                <thead className="border-b border-sidebar-border/70 text-muted-foreground dark:border-sidebar-border">
                    <tr>
                        <th className="px-4 py-2 font-medium">Name</th>
                        <th className="px-4 py-2 font-medium">Owner</th>
                        <th className="px-4 py-2 font-medium">Addresses</th>
                        <th className="px-4 py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    {nodes.map((node) => (
                        <tr
                            key={node.id}
                            className="border-b border-sidebar-border/70 last:border-0 dark:border-sidebar-border"
                        >
                            <td className="px-4 py-2 font-medium">
                                {node.givenName || node.name}
                            </td>
                            <td className="px-4 py-2">
                                {node.user?.name ?? '—'}
                            </td>
                            <td className="px-4 py-2 font-mono text-xs">
                                {node.ipAddresses.join(', ')}
                            </td>
                            <td className="px-4 py-2">
                                {node.online ? 'Online' : 'Offline'}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export default function Dashboard({ nodes }: Props) {
    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div>
                    <h1 className="text-lg font-semibold">Nodes</h1>
                    <p className="text-sm text-muted-foreground">
                        A read-only check that this app can reach headscale. The
                        full dashboard comes in a later phase.
                    </p>
                </div>

                <Deferred
                    data="nodes"
                    fallback={<NodesSkeleton />}
                    rescue={
                        <p className="text-sm text-destructive">
                            Could not load nodes from headscale. The status at
                            the top of the page has the reason.
                        </p>
                    }
                >
                    <NodesTable nodes={nodes ?? []} />
                </Deferred>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
