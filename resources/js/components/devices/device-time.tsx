import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useNow } from '@/hooks/use-now';
import { formatAbsolute, formatRelative } from '@/lib/time';
import { cn } from '@/lib/utils';

type Props = {
    timestamp: string;
    className?: string;
};

export function RelativeTime({ timestamp, className }: Props) {
    const now = useNow();

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span className={className} tabIndex={0}>
                    {formatRelative(timestamp, now)}
                </span>
            </TooltipTrigger>
            <TooltipContent>{formatAbsolute(timestamp)}</TooltipContent>
        </Tooltip>
    );
}

const expiryClasses: Record<App.Enums.NodeExpiryStatus, string> = {
    never: '',
    active: '',
    'expiring-soon': 'text-amber-600 dark:text-amber-400',
    expired: 'text-red-600 dark:text-red-400',
};

export function ExpiryTime({
    expiry,
    status,
}: {
    expiry: string | null;
    status: App.Enums.NodeExpiryStatus;
}) {
    if (!expiry) {
        return <span className="text-muted-foreground">Never</span>;
    }

    return (
        <RelativeTime
            timestamp={expiry}
            className={cn(expiryClasses[status])}
        />
    );
}

export function DeviceExpiry({ node }: { node: App.Data.Headscale.NodeData }) {
    return <ExpiryTime expiry={node.expiry} status={node.expiryStatus} />;
}

/**
 * Headscale stops updating lastSeen while a node stays connected, so for an
 * online node the stored time would look far older than it really is.
 */
export function DeviceLastSeen({
    node,
}: {
    node: App.Data.Headscale.NodeData;
}) {
    if (node.online) {
        return <span>Now</span>;
    }

    if (!node.lastSeen) {
        return <span className="text-muted-foreground">Never</span>;
    }

    return <RelativeTime timestamp={node.lastSeen} />;
}
