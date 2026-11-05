import { Head, Link, usePage } from '@inertiajs/react';
import { useBackgroundPoll } from '@/hooks/use-background-poll';
import type { LucideIcon } from 'lucide-react';
import {
    CheckCircle2,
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
                    className="group relative flex flex-col justify-between gap-5 overflow-hidden rounded-xl border border-border/70 bg-card p-4 surface-raised transition-[transform,box-shadow,border-color] duration-200 hover:-translate-y-0.5 hover:border-primary/35 hover:shadow-overlay focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:outline-none"
                >
                    <span className="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary transition-colors group-hover:bg-primary/18">
                        <Icon className="size-4.5" />
                    </span>
                    <span className="flex flex-col gap-0.5">
                        <span className="text-3xl leading-none font-semibold tabular-nums">
                            {value}
                        </span>
                        <span className="text-sm text-muted-foreground">
                            {label}
                        </span>
                    </span>
                </Link>
            ))}
        </div>
    );
}

function AttentionRow({ item }: { item: AttentionItem }) {
    return (
        <li className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5 border-b border-border/50 py-2 text-sm last:border-0 last:pb-0">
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
            <div className="flex items-center gap-3 rounded-xl border border-border/70 bg-card p-4 text-sm text-muted-foreground">
                <span className="flex size-9 items-center justify-center rounded-lg bg-success/12 text-success">
                    <CheckCircle2 className="size-4.5" />
                </span>
                Nothing needs attention.
            </div>
        );
    }

    return (
        <TooltipProvider>
            <div className="grid gap-3">
                {groups.map((group) => (
                    <section
                        key={group.kind}
                        className="grid gap-1 overflow-hidden rounded-xl border border-border/70 bg-card p-4 surface-raised"
                    >
                        <Link
                            href={group.href}
                            className="group flex items-center gap-2 text-sm font-medium transition-colors hover:text-primary"
                        >
                            <Clock className="size-4 text-muted-foreground transition-colors group-hover:text-primary" />
                            {group.title}
                            <span className="ml-auto flex h-5 min-w-5 items-center justify-center rounded-full bg-primary/10 px-1.5 text-xs font-semibold text-primary tabular-nums">
                                {group.items.length}
                            </span>
                        </Link>
                        <ul className="grid">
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
            <div className="flex flex-col gap-8 p-4 md:p-6">
                <h1 className="text-2xl font-semibold">Dashboard</h1>

                {overview ? (
                    <>
                        <Tiles tiles={buildTiles(overview.counts)} />
                        <section className="grid gap-3">
                            <h2 className="text-xs font-semibold tracking-widest text-muted-foreground uppercase">
                                Needs attention
                            </h2>
                            <Attention items={overview.attention} />
                        </section>
                    </>
                ) : lastUpdateFailed ? (
                    <p className="rounded-xl border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive">
                        Could not load the overview from headscale. The status
                        at the top of the page has the reason.
                    </p>
                ) : (
                    <div className="grid grid-cols-2 gap-3 md:grid-cols-4">
                        {Array.from({ length: 8 }, (_, index) => (
                            <Skeleton
                                key={index}
                                className="h-28 w-full rounded-xl"
                            />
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
