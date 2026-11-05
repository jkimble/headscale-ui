import { EmptyState } from '@/components/empty-state';
import { Share2 } from 'lucide-react';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import RouteController from '@/actions/App/Http/Controllers/RouteController';
import { OnlineDot } from '@/components/devices/device-badges';
import { cn } from '@/lib/utils';

type ExitNode = App.Data.Headscale.ExitNodeData;

function ExitSwitch({
    node,
    disabled,
    onToggle,
}: {
    node: ExitNode;
    disabled: boolean;
    onToggle: () => void;
}) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={node.enabled}
            aria-label={`Exit node ${node.nodeName}`}
            disabled={disabled}
            onClick={onToggle}
            className={cn(
                'relative inline-flex h-5 w-9 items-center rounded-full transition-colors focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50',
                node.enabled ? 'bg-primary' : 'bg-input',
            )}
        >
            <span
                className={cn(
                    'inline-block size-4 rounded-full bg-card shadow-raised transition-transform',
                    node.enabled ? 'translate-x-4.5' : 'translate-x-0.5',
                )}
            />
        </button>
    );
}

export function ExitNodes({ nodes }: { nodes: ExitNode[] }) {
    const [processingId, setProcessingId] = useState<string | null>(null);

    const toggle = (node: ExitNode) => {
        setProcessingId(node.nodeId);
        router.post(
            RouteController.setExitNode(node.nodeId).url,
            { enabled: !node.enabled },
            {
                preserveScroll: true,
                onFinish: () => setProcessingId(null),
            },
        );
    };

    if (nodes.length === 0) {
        return (
            <EmptyState
                icon={Share2}
                title="No device is offering to be an exit node"
            />
        );
    }

    return (
        <div className="flex flex-col gap-3">
            <p className="text-sm text-muted-foreground">
                An exit node carries all the internet traffic of any device that
                chooses to use it.
            </p>

            <div className="overflow-x-auto rounded-xl border border-border/70 bg-card surface-raised">
                <table className="w-full text-left text-sm">
                    <thead className="border-b border-border/70 bg-muted/40 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        <tr>
                            <th scope="col" className="px-3 py-2 font-medium">
                                Device
                            </th>
                            <th scope="col" className="px-3 py-2 font-medium">
                                Owner
                            </th>
                            <th scope="col" className="px-3 py-2 font-medium">
                                Status
                            </th>
                            <th scope="col" className="px-3 py-2 font-medium">
                                Routes
                            </th>
                            <th scope="col" className="px-3 py-2 font-medium">
                                Exit node
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {nodes.map((node) => (
                            <tr
                                key={node.nodeId}
                                className="border-b border-border/60 transition-colors last:border-0 hover:bg-accent/40"
                            >
                                <td className="px-3 py-2">
                                    <Link
                                        href={
                                            DeviceController.show(node.nodeId)
                                                .url
                                        }
                                        className="font-medium hover:underline"
                                    >
                                        {node.nodeName}
                                    </Link>
                                </td>
                                <td className="px-3 py-2">
                                    {node.ownerName ?? '—'}
                                </td>
                                <td className="px-3 py-2">
                                    <OnlineDot online={node.online} />
                                </td>
                                <td className="px-3 py-2 font-mono text-xs">
                                    {node.routes.join(', ') || '—'}
                                </td>
                                <td className="px-3 py-2">
                                    <span className="flex items-center gap-2">
                                        <ExitSwitch
                                            node={node}
                                            disabled={processingId !== null}
                                            onToggle={() => toggle(node)}
                                        />
                                        {node.enabled ? 'On' : 'Off'}
                                    </span>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
