import { Head, router } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import MaintenanceController from '@/actions/App/Http/Controllers/MaintenanceController';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Skeleton } from '@/components/ui/skeleton';

type Props = {
    status?: App.Data.Headscale.HeadscaleStatusData;
    addressCoverage?: App.Data.Headscale.AddressCoverageData;
    canSeedDemoData: boolean;
};

const stateLabels: Record<App.Enums.HeadscaleHealthState, string> = {
    healthy: 'Healthy',
    degraded: 'Degraded',
    unreachable: 'Unreachable',
};

function Panel({
    title,
    children,
}: {
    title: string;
    children: React.ReactNode;
}) {
    return (
        <section className="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <h2 className="font-medium">{title}</h2>
            {children}
        </section>
    );
}

function Backfill({
    coverage,
}: {
    coverage?: App.Data.Headscale.AddressCoverageData;
}) {
    const [isConfirming, setIsConfirming] = useState(false);
    const [processing, setProcessing] = useState(false);
    const [changes, setChanges] = useState<string[] | null>(null);

    const run = () => {
        setProcessing(true);

        router.post(
            MaintenanceController.backfill().url,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: (page) => {
                    const { backfillChanges } = page.flash as {
                        backfillChanges?: string[];
                    };

                    setChanges(backfillChanges ?? []);
                },
                onFinish: () => {
                    setProcessing(false);
                    setIsConfirming(false);
                },
            },
        );
    };

    return (
        <Panel title="Backfill IPs">
            <p className="text-sm text-muted-foreground">
                Makes every device&apos;s addresses match the prefixes in
                headscale&apos;s config. Devices missing an address get one, and
                if a prefix was removed from the config, its addresses are taken
                away from every device.
            </p>

            <Alert>
                <TriangleAlert />
                <AlertTitle>There is no preview</AlertTitle>
                <AlertDescription>
                    Headscale can&apos;t show what this would change. You only
                    see the list after it has run.
                </AlertDescription>
            </Alert>

            {coverage && (
                <p className="text-sm">
                    {coverage.withIpv4} of {coverage.devices} devices have an
                    IPv4 address, and {coverage.withIpv6} have an IPv6 address.
                </p>
            )}

            <div>
                <Button variant="outline" onClick={() => setIsConfirming(true)}>
                    Run backfill
                </Button>
            </div>

            {changes && (
                <div className="grid gap-1 text-sm">
                    <p className="font-medium">
                        {changes.length === 0
                            ? 'Nothing needed changing.'
                            : 'What changed:'}
                    </p>
                    <ul className="list-disc pl-5">
                        {changes.map((change) => (
                            <li key={change}>{change}</li>
                        ))}
                    </ul>
                </div>
            )}

            <Dialog
                open={isConfirming}
                onOpenChange={(open) => !open && setIsConfirming(false)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Run the backfill?</DialogTitle>
                        <DialogDescription>
                            This changes real device addresses straight away,
                            and you can&apos;t preview it first.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setIsConfirming(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            disabled={processing}
                            onClick={run}
                        >
                            Run backfill
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </Panel>
    );
}

export default function MaintenanceIndex({
    status,
    addressCoverage,
    canSeedDemoData,
}: Props) {
    return (
        <>
            <Head title="Maintenance" />
            <div className="flex max-w-3xl flex-col gap-4 p-4">
                <h1 className="text-lg font-semibold">Maintenance</h1>

                <Panel title="Server health">
                    {status ? (
                        <p className="text-sm">
                            <span className="font-medium">
                                {stateLabels[status.state]}.
                            </span>{' '}
                            {status.message}
                        </p>
                    ) : (
                        <Skeleton className="h-5 w-64" />
                    )}
                </Panel>

                <Backfill coverage={addressCoverage} />

                {canSeedDemoData && (
                    <Panel title="Demo data">
                        <p className="text-sm text-muted-foreground">
                            Adds three demo devices to the fake server. This
                            only appears on the fake driver in local
                            development.
                        </p>
                        <div>
                            <Button
                                variant="outline"
                                onClick={() =>
                                    router.post(
                                        MaintenanceController.seed().url,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                Add demo devices
                            </Button>
                        </div>
                    </Panel>
                )}
            </div>
        </>
    );
}

MaintenanceIndex.layout = {
    breadcrumbs: [
        { title: 'Maintenance', href: MaintenanceController.index() },
    ],
};
