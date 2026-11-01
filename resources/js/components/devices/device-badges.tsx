import { Badge } from '@/components/ui/badge';
import { registerMethodLabels } from '@/lib/devices';
import { cn } from '@/lib/utils';

type Node = App.Data.Headscale.NodeData;

export function OnlineDot({ online }: { online: boolean }) {
    return (
        <span className="inline-flex items-center gap-2">
            <span
                className={cn(
                    'size-2 rounded-full',
                    online ? 'bg-emerald-500' : 'bg-neutral-400',
                )}
            />
            {online ? 'Online' : 'Offline'}
        </span>
    );
}

export function RoleBadges({ node }: { node: Node }) {
    return (
        <span className="flex flex-wrap gap-1">
            {node.isExitNode && <Badge variant="secondary">Exit node</Badge>}
            {node.isSubnetRouter && (
                <Badge variant="secondary">Subnet router</Badge>
            )}
            {node.pendingRoutes.length > 0 && (
                <Badge
                    variant="outline"
                    className="border-amber-500/50 text-amber-600 dark:text-amber-400"
                >
                    {node.pendingRoutes.length} pending
                </Badge>
            )}
        </span>
    );
}

export function TagChips({ tags }: { tags: string[] }) {
    return (
        <span className="flex flex-wrap gap-1">
            {tags.map((tag) => (
                <Badge key={tag} variant="outline">
                    {tag}
                </Badge>
            ))}
        </span>
    );
}

export function RegisterMethodBadge({ node }: { node: Node }) {
    return (
        <Badge variant="outline">
            {registerMethodLabels[node.registerMethod]}
        </Badge>
    );
}
