import { Head, Link, usePage } from '@inertiajs/react';
import { useBackgroundPoll } from '@/hooks/use-background-poll';
import type { LucideIcon } from 'lucide-react';
import {
    Clock,
    KeyRound,
    MonitorOff,
    MonitorSmartphone,
    Radio,
    Route,
    Share2,
    Users,
    Wifi,
} from 'lucide-react';
import ApiKeyController from '@/actions/App/Http/Controllers/ApiKeyController';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import PreAuthKeyController from '@/actions/App/Http/Controllers/PreAuthKeyController';
import RouteController from '@/actions/App/Http/Controllers/RouteController';
import UserController from '@/actions/App/Http/Controllers/UserController';
import { RelativeTime } from '@/components/devices/device-time';
import { Skeleton } from '@/components/ui/skeleton';
import { TooltipProvider } from '@/components/ui/tooltip';
import { dashboard } from '@/routes';

type Overview = App.Data.Headscale.TailnetOverviewData;
type AttentionItem = App.Data.Headscale.AttentionItemData;

type Props = {
    overview?: Overview;
};

type Tile = {
    label: string;
    value: number;
    href: ReturnType<typeof DeviceController.index>;
    icon: LucideIcon;
};

const attentionGroups: {
    kind: App.Enums.AttentionKind;
    title: string;
    href: ReturnType<typeof DeviceController.index>;
}[] = [
    {
        kind: 'pending-route',
        title: 'Routes awaiting approval',
        href: RouteController.index(),
    },
    {
        kind: 'expiring-api-key',
        title: 'API keys expiring within 7 days',
        href: ApiKeyController.index(),
    },
    {
        kind: 'expiring-node',
        title: 'Devices expiring within 7 days',
        href: DeviceController.index({ query: { status: 'expiring' } }),
    },
    {
        kind: 'expiring-pre-auth-key',
        title: 'Pre-auth keys expiring within 7 days',
        href: PreAuthKeyController.index(),
    },
    {
        kind: 'stale-node',
        title: 'Devices not seen in 30 days',
        href: DeviceController.index({ query: { status: 'stale' } }),
    },
];

function buildTiles(counts: App.Data.Headscale.TailnetCountsData): Tile[] {
    return [
        {
            label: 'Devices',
            value: counts.totalNodes,
            href: DeviceController.index(),
            icon: MonitorSmartphone,
        },
        {
            label: 'Online',
            value: counts.onlineNodes,
            href: DeviceController.index({ query: { status: 'online' } }),
            icon: Wifi,
        },
        {
            label: 'Offline',
            value: counts.offlineNodes,
            href: DeviceController.index({ query: { status: 'offline' } }),
            icon: MonitorOff,
        },
        {
            label: 'Exit nodes',
            value: counts.exitNodes,
            href: DeviceController.index({ query: { role: 'exit' } }),
            icon: Share2,
        },
        {
            label: 'Subnet routers',
            value: counts.subnetRouters,
            href: DeviceController.index({ query: { role: 'subnet' } }),
            icon: Radio,
        },
        {
            label: 'Users',
            value: counts.users,
            href: UserController.index(),
            icon: Users,
        },
        {
            label: 'Active pre-auth keys',
            value: counts.activePreAuthKeys,
            href: PreAuthKeyController.index(),
            icon: KeyRound,
        },
        {
            label: 'Routes to approve',
            value: counts.pendingRoutes,
            href: RouteController.index(),
            icon: Route,
        },
    ];
}

function Tiles({ tiles }: { tiles: Tile[] }) {
    return (
        <div className="grid grid-cols-2 gap-3 md:grid-cols-4">
            {tiles.map(({ label, value, href, icon: Icon }) => (
                <Link
                    key={label}
                    href={href}
                    className="grid gap-1 rounded-xl border border-sidebar-border/70 p-4 transition-colors hover:bg-accent dark:border-sidebar-border"
                >
                    <span className="flex items-center gap-2 text-sm text-muted-foreground">
                        <Icon className="size-4" />
                        {label}
                    </span>
                    <span className="text-2xl font-semibold tabular-nums">
                        {value}
                    </span>
                </Link>
            ))}
        </div>
    );
}

function AttentionRow({ item }: { item: AttentionItem }) {
    return (
        <li className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5 text-sm">
            <span className="min-w-0 font-medium break-all">{item.title}</span>
            <span className="flex flex-wrap items-baseline gap-x-2 text-muted-foreground">
                {item.detail && <span>{item.detail}</span>}
                {item.at && <RelativeTime timestamp={item.at} />}
            </span>
        </li>
    );
}

function Attention({ items }: { items: AttentionItem[] }) {
    const groups = attentionGroups
        .map((group) => ({
            ...group,
            items: items.filter((item) => item.kind === group.kind),
        }))
        .filter((group) => group.items.length > 0);

    if (groups.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Nothing needs attention.
            </p>
        );
    }

    return (
        <TooltipProvider>
            <div className="grid gap-3">
                {groups.map((group) => (
                    <section
                        key={group.kind}
                        className="grid gap-2 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                    >
                        <Link
                            href={group.href}
                            className="flex items-center gap-2 text-sm font-medium underline-offset-4 hover:underline"
                        >
                            <Clock className="size-4 text-muted-foreground" />
                            {group.title} ({group.items.length})
                        </Link>
                        <ul className="grid gap-1">
                            {group.items.map((item) => (
                                <AttentionRow
                                    key={`${item.targetId}-${item.detail}`}
                                    item={item}
                                />
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
        </TooltipProvider>
    );
}

export default function Dashboard({ overview }: Props) {
    const page = usePage();
    const lastUpdateFailed = page.rescuedProps?.includes('overview') ?? false;

    useBackgroundPoll(page.props.headscale?.pollMs ?? 8000, {
        only: ['overview'],
    });

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-col gap-6 p-4">
                <h1 className="text-lg font-semibold">Dashboard</h1>

                {overview ? (
                    <>
                        <Tiles tiles={buildTiles(overview.counts)} />
                        <section className="grid gap-3">
                            <h2 className="font-medium">Needs attention</h2>
                            <Attention items={overview.attention} />
                        </section>
                    </>
                ) : lastUpdateFailed ? (
                    <p className="text-sm text-destructive">
                        Could not load the overview from headscale. The status
                        at the top of the page has the reason.
                    </p>
                ) : (
                    <div className="grid grid-cols-2 gap-3 md:grid-cols-4">
                        {Array.from({ length: 8 }, (_, index) => (
                            <Skeleton key={index} className="h-24 w-full" />
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
