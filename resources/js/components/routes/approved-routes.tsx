import { EmptyState } from '@/components/empty-state';
import { Network } from 'lucide-react';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import RouteController from '@/actions/App/Http/Controllers/RouteController';
import { OnlineDot } from '@/components/devices/device-badges';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type RouteEntry = App.Data.Headscale.RouteEntryData;

export function ApprovedRoutes({ entries }: { entries: RouteEntry[] }) {
    const [revoking, setRevoking] = useState<RouteEntry | null>(null);
    const [processing, setProcessing] = useState(false);

    const revoke = () => {
        if (!revoking) {
            return;
        }

        setProcessing(true);
        router.post(
            RouteController.revoke().url,
            { nodeId: revoking.nodeId, route: revoking.route },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setRevoking(null);
                },
            },
        );
    };

    if (entries.length === 0) {
        return (
            <EmptyState
                icon={Network}
                title="No subnet routes are approved yet"
            />
        );
    }

    return (
        <>
            <div className="overflow-x-auto rounded-xl border border-border/70 bg-card surface-raised">
                <table className="w-full text-left text-sm">
                    <thead className="border-b border-border/70 bg-muted/40 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        <tr>
                            <th scope="col" className="px-3 py-2 font-medium">
                                Route
                            </th>
                            <th scope="col" className="px-3 py-2 font-medium">
                                Device
                            </th>
                            <th scope="col" className="px-3 py-2 font-medium">
                                Owner
                            </th>
                            <th scope="col" className="px-3 py-2 font-medium">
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
                                key={`${entry.nodeId}|${entry.route}`}
                                className="border-b border-border/60 transition-colors last:border-0 hover:bg-accent/40"
                            >
                                <td className="px-3 py-2 font-mono text-xs">
                                    {entry.route}
                                    {!entry.isAdvertised && (
                                        <span className="ml-2 font-sans text-muted-foreground">
                                            no longer advertised
                                        </span>
                                    )}
                                </td>
                                <td className="px-3 py-2">
                                    <Link
                                        href={
                                            DeviceController.show(entry.nodeId)
                                                .url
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
                                        onClick={() => setRevoking(entry)}
                                    >
                                        Revoke
                                    </Button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <Dialog
                open={revoking !== null}
                onOpenChange={(open) => !open && setRevoking(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Revoke this route?</DialogTitle>
                        <DialogDescription>
                            Devices will stop reaching {revoking?.route} through{' '}
                            {revoking?.nodeName}.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="ghost"
                            onClick={() => setRevoking(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            disabled={processing}
                            onClick={revoke}
                        >
                            Revoke
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
