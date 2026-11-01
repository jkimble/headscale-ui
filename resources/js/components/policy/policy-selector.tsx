import { Badge } from '@/components/ui/badge';

export type NodeNames = Map<string, string>;

type Props = {
    selector: App.Data.Headscale.PolicySelectorData;
    nodeNames: NodeNames;
};

function namesOf(ids: string[], nodeNames: NodeNames): string[] {
    return ids.map((id) => nodeNames.get(id) ?? id);
}

function summarize(
    selector: App.Data.Headscale.PolicySelectorData,
    nodeNames: NodeNames,
): string {
    const devices = namesOf(selector.nodeIds, nodeNames);
    const routers = namesOf(selector.routedByNodeIds, nodeNames);
    const isSpecial =
        selector.kind === 'wildcard' || selector.kind === 'autogroup';

    const parts = [
        selector.description,
        !isSpecial && devices.length > 0 ? devices.join(', ') : null,
        routers.length > 0 ? `through ${routers.join(', ')}` : null,
        !isSpecial && devices.length === 0 && routers.length === 0
            ? 'no devices'
            : null,
    ];

    return parts.filter(Boolean).join(' · ');
}

export function PolicySelector({ selector, nodeNames }: Props) {
    return (
        <span className="inline-flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
            <Badge variant="outline" className="font-mono font-normal">
                {selector.value}
            </Badge>
            <span className="text-xs text-muted-foreground">
                {summarize(selector, nodeNames)}
            </span>
        </span>
    );
}
