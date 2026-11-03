import { EmptyState } from '@/components/empty-state';
import { History } from 'lucide-react';
import { Head, Link } from '@inertiajs/react';
import ActivityController from '@/actions/App/Http/Controllers/ActivityController';
import { RelativeTime } from '@/components/devices/device-time';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { TooltipProvider } from '@/components/ui/tooltip';

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Props = {
    activity: Paginated<App.Data.ActivityData>;
};

const resultDisplay: Record<
    App.Enums.ActivityResult,
    { label: string; variant: 'secondary' | 'outline' | 'destructive' }
> = {
    succeeded: { label: 'Succeeded', variant: 'secondary' },
    partial: { label: 'Partly failed', variant: 'outline' },
    failed: { label: 'Failed', variant: 'destructive' },
};

function targetLabel(entry: App.Data.ActivityData): string | null {
    return entry.targetId ? `${entry.targetType} ${entry.targetId}` : null;
}

export default function ActivityIndex({ activity }: Props) {
    return (
        <>
            <Head title="Activity" />
            <div className="flex flex-col gap-4 p-4">
                <div>
                    <h1 className="text-lg font-semibold">Activity</h1>
                    <p className="text-sm text-muted-foreground">
                        This covers only what was done through this app.
                        Headscale has no audit log, so changes made with its CLI
                        or by OIDC logins don&apos;t appear here.
                    </p>
                </div>

                {activity.data.length === 0 ? (
                    <EmptyState
                        icon={History}
                        title="Nothing has been done through this app yet"
                    />
                ) : (
                    <TooltipProvider>
                        <ul className="divide-y divide-sidebar-border/70 rounded-xl border border-sidebar-border/70 dark:divide-sidebar-border dark:border-sidebar-border">
                            {activity.data.map((entry) => (
                                <li
                                    key={entry.id}
                                    className="grid gap-1 p-3 text-sm"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="font-medium">
                                            {entry.label}
                                        </span>
                                        <Badge
                                            variant={
                                                resultDisplay[entry.result]
                                                    .variant
                                            }
                                        >
                                            {resultDisplay[entry.result].label}
                                        </Badge>
                                    </div>
                                    {(entry.summary || targetLabel(entry)) && (
                                        <p className="break-all">
                                            {[targetLabel(entry), entry.summary]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    )}
                                    {entry.message && (
                                        <p className="text-destructive">
                                            {entry.message}
                                        </p>
                                    )}
                                    <p className="text-muted-foreground">
                                        {entry.actor} ·{' '}
                                        <RelativeTime
                                            timestamp={entry.createdAt}
                                        />
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </TooltipProvider>
                )}

                {activity.last_page > 1 && (
                    <nav
                        className="flex items-center justify-between gap-2"
                        aria-label="Activity pages"
                    >
                        <Button
                            variant="outline"
                            size="sm"
                            asChild={activity.prev_page_url !== null}
                            disabled={activity.prev_page_url === null}
                        >
                            {activity.prev_page_url ? (
                                <Link href={activity.prev_page_url}>Newer</Link>
                            ) : (
                                'Newer'
                            )}
                        </Button>
                        <span className="text-sm text-muted-foreground">
                            Page {activity.current_page} of {activity.last_page}
                        </span>
                        <Button
                            variant="outline"
                            size="sm"
                            asChild={activity.next_page_url !== null}
                            disabled={activity.next_page_url === null}
                        >
                            {activity.next_page_url ? (
                                <Link href={activity.next_page_url}>Older</Link>
                            ) : (
                                'Older'
                            )}
                        </Button>
                    </nav>
                )}
            </div>
        </>
    );
}

ActivityIndex.layout = {
    breadcrumbs: [{ title: 'Activity', href: ActivityController() }],
};
