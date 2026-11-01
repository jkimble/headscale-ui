import { usePage, usePoll } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Skeleton } from '@/components/ui/skeleton';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

const stateDisplay: Record<
    App.Enums.HeadscaleHealthState,
    { label: string; dotClassName: string }
> = {
    healthy: { label: 'Healthy', dotClassName: 'bg-emerald-500' },
    degraded: { label: 'Degraded', dotClassName: 'bg-amber-500' },
    unreachable: { label: 'Unreachable', dotClassName: 'bg-red-500' },
};

export function HeadscaleStatusPill() {
    const { headscale, headscaleStatus } = usePage().props;

    usePoll(
        headscale?.pollMs ?? 8000,
        { only: ['headscaleStatus'] },
        { background: 'pause' },
    );

    if (!headscaleStatus) {
        return <Skeleton className="h-6 w-24 rounded-md" />;
    }

    const { label, dotClassName } = stateDisplay[headscaleStatus.state];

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
                            {label}
                        </Badge>
                    </TooltipTrigger>
                    <TooltipContent>{headscaleStatus.message}</TooltipContent>
                </Tooltip>
            </TooltipProvider>
        </div>
    );
}
