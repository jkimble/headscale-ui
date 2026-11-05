import { usePage } from '@inertiajs/react';
import { useBackgroundPoll } from '@/hooks/use-background-poll';
import { Badge } from '@/components/ui/badge';
import { Skeleton } from '@/components/ui/skeleton';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useConnection } from '@/hooks/use-connection';
import { cn } from '@/lib/utils';

const stateDisplay: Record<
    App.Enums.HeadscaleHealthState,
    { label: string; dotClassName: string }
> = {
    healthy: {
        label: 'Healthy',
        dotClassName: 'bg-success ring-2 ring-success/25',
    },
    degraded: {
        label: 'Degraded',
        dotClassName: 'bg-warning ring-2 ring-warning/25',
    },
    unreachable: {
        label: 'Unreachable',
        dotClassName: 'bg-destructive ring-2 ring-destructive/25',
    },
};

export function HeadscaleStatusPill() {
    const { headscale, headscaleStatus } = usePage().props;
    const isConnected = useConnection();

    useBackgroundPoll(headscale?.pollMs ?? 8000, { only: ['headscaleStatus'] });

    if (!headscaleStatus) {
        return <Skeleton className="h-6 w-24 rounded-md" />;
    }

    const { label, dotClassName } =
        stateDisplay[isConnected ? headscaleStatus.state : 'unreachable'];
    const message = isConnected
        ? headscaleStatus.message
        : 'This app stopped responding, so this page may be out of date. It updates again when the app is back.';

    return (
        <div className="flex items-center gap-2">
            {headscale?.usesFakeData && (
                <Badge variant="secondary">Fake data</Badge>
            )}
            <TooltipProvider>
                <Tooltip>
                    <TooltipTrigger asChild>
                        <Badge variant="outline" role="status" tabIndex={0}>
                            <span
                                className={cn(
                                    'size-2 rounded-full',
                                    dotClassName,
                                )}
                            />
                            {isConnected ? label : 'App unreachable'}
                        </Badge>
                    </TooltipTrigger>
                    <TooltipContent>{message}</TooltipContent>
                </Tooltip>
            </TooltipProvider>
        </div>
    );
}
