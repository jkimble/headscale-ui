import { Head, usePage } from '@inertiajs/react';
import { useBackgroundPoll } from '@/hooks/use-background-poll';
import { useState } from 'react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import { BulkOperationStatus } from '@/components/devices/bulk-operation-status';
import { DevicesTable } from '@/components/devices/devices-table';
import { Skeleton } from '@/components/ui/skeleton';
import { useNow } from '@/hooks/use-now';

type Props = {
    nodes?: App.Data.Headscale.NodeData[];
    tagCatalog?: App.Data.Headscale.TagCatalogData;
    bulkOperation: App.Data.Headscale.BulkOperationData | null;
};

export default function DevicesIndex({
    nodes,
    tagCatalog,
    bulkOperation,
}: Props) {
    const page = usePage();
    const lastUpdateFailed = page.rescuedProps?.includes('nodes') ?? false;

    const now = useNow(1000);
    const [updatedAt, setUpdatedAt] = useState(() => Date.now());

    useBackgroundPoll(page.props.headscale?.pollMs ?? 8000, {
        only: ['nodes', 'bulkOperation'],
        onSuccess: () => setUpdatedAt(Date.now()),
    });

    const secondsSinceUpdate = Math.max(
        0,
        Math.round((now - updatedAt) / 1000),
    );

    return (
        <>
            <Head title="Devices" />
            <div className="flex h-[calc(100svh-6rem)] flex-col gap-4 p-4 md:p-6">
                <div className="flex items-baseline justify-between gap-4">
                    <h1 className="text-2xl font-semibold">Devices</h1>
                    {nodes && (
                        <p className="text-xs text-muted-foreground">
                            {lastUpdateFailed
                                ? 'Could not refresh. Showing the last list.'
                                : `Updated ${secondsSinceUpdate}s ago`}
                        </p>
                    )}
                </div>

                {bulkOperation && (
                    <BulkOperationStatus
                        operation={bulkOperation}
                        dismissUrl={DeviceController.index().url}
                    />
                )}

                {nodes ? (
                    <DevicesTable nodes={nodes} tagCatalog={tagCatalog} />
                ) : lastUpdateFailed ? (
                    <p className="rounded-xl border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive">
                        Could not load devices from headscale. The status at the
                        top of the page has the reason.
                    </p>
                ) : (
                    <div className="space-y-2">
                        <Skeleton className="h-10 w-full" />
                        <Skeleton className="h-10 w-full" />
                        <Skeleton className="h-10 w-full" />
                    </div>
                )}
            </div>
        </>
    );
}

DevicesIndex.layout = {
    breadcrumbs: [{ title: 'Devices', href: DeviceController.index() }],
};
