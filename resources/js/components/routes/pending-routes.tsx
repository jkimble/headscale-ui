import { EmptyState } from '@/components/empty-state';
import { CircleCheck } from 'lucide-react';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import RouteController from '@/actions/App/Http/Controllers/RouteController';
import { OnlineDot } from '@/components/devices/device-badges';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';

type RouteEntry = App.Data.Headscale.RouteEntryData;

function entryKey(entry: RouteEntry): string {
    return `${entry.nodeId}|${entry.route}`;
}

type Props = {
    entries: RouteEntry[];
    pendingExitNodes: number;
};

export function PendingRoutes({ entries, pendingExitNodes }: Props) {
    const [selected, setSelected] = useState<string[]>([]);
    const [processing, setProcessing] = useState(false);

    const selectedEntries = entries.filter((entry) =>
        selected.includes(entryKey(entry)),
    );
    const allSelected =
        entries.length > 0 && selectedEntries.length === entries.length;

    const toggle = (entry: RouteEntry, checked: boolean) => {
        const key = entryKey(entry);

        setSelected(
            checked
                ? [...selected, key]
                : selected.filter((item) => item !== key),
        );
    };

    const approve = (entry: RouteEntry) => {
        setProcessing(true);
        router.post(
            RouteController.approve().url,
            { nodeId: entry.nodeId, route: entry.route },
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    const approveSelected = () => {
        setProcessing(true);
        router.post(
            RouteController.approveMany().url,
            {
                items: selectedEntries.map(({ nodeId, route }) => ({
                    nodeId,
                    route,
                })),
            },
            {
                onSuccess: () => setSelected([]),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <div className="flex flex-col gap-3">
            {pendingExitNodes > 0 && (
                <p className="text-sm text-muted-foreground">
                    {pendingExitNodes}{' '}
                    {pendingExitNodes === 1 ? 'exit node is' : 'exit nodes are'}{' '}
                    also waiting. They are on the Exit nodes tab.
                </p>
            )}

            {entries.length === 0 ? (
                <EmptyState
                    icon={CircleCheck}
                    title="No subnet routes are waiting for approval"
                />
            ) : (
                <>
                    {selectedEntries.length > 0 && (
                        <div className="flex items-center gap-2 rounded-lg border border-sidebar-border/70 bg-muted/40 px-3 py-2 text-sm dark:border-sidebar-border">
                            <span className="font-medium">
                                {selectedEntries.length} selected
                            </span>
                            <Button
                                size="sm"
                                disabled={processing}
                                onClick={approveSelected}
                            >
                                Approve selected
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => setSelected([])}
                            >
                                Clear
                            </Button>
                        </div>
                    )}

                    <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-sidebar-border/70 text-muted-foreground dark:border-sidebar-border">
                                <tr>
                                    <th scope="col" className="w-10 px-3 py-2">
                                        <Checkbox
                                            aria-label="Select all routes"
                                            checked={allSelected}
                                            onCheckedChange={(checked) =>
                                                setSelected(
                                                    checked === true
                                                        ? entries.map(entryKey)
                                                        : [],
                                                )
                                            }
                                        />
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 font-medium"
                                    >
                                        Route
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 font-medium"
                                    >
                                        Device
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 font-medium"
                                    >
                                        Owner
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 font-medium"
                                    >
                                        Status
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {entries.map((entry) => (
                                    <tr
                                        key={entryKey(entry)}
                                        className="border-b border-sidebar-border/70 last:border-0 dark:border-sidebar-border"
                                    >
                                        <td className="px-3 py-2">
                                            <Checkbox
                                                aria-label={`Select ${entry.route} on ${entry.nodeName}`}
                                                checked={selected.includes(
                                                    entryKey(entry),
                                                )}
                                                onCheckedChange={(checked) =>
                                                    toggle(
                                                        entry,
                                                        checked === true,
                                                    )
                                                }
                                            />
                                        </td>
                                        <td className="px-3 py-2 font-mono text-xs">
                                            {entry.route}
                                        </td>
                                        <td className="px-3 py-2">
                                            <Link
                                                href={
                                                    DeviceController.show(
                                                        entry.nodeId,
                                                    ).url
                                                }
                                                className="font-medium hover:underline"
                                            >
                                                {entry.nodeName}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-2">
                                            {entry.ownerName ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            <OnlineDot online={entry.online} />
                                        </td>
                                        <td className="px-3 py-2 text-right">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                disabled={processing}
                                                onClick={() => approve(entry)}
                                            >
                                                Approve
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </>
            )}
        </div>
    );
}
