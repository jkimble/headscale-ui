import { CopyValue } from '@/components/copy-value';
import { deviceName } from '@/lib/devices';

function commandsFor(node: App.Data.Headscale.NodeData) {
    const id = `-i ${node.id}`;

    return [
        { label: 'Rename', command: `headscale nodes rename ${id} NEW_NAME` },
        {
            label: 'Set tags',
            command: `headscale nodes tag ${id} -t ${node.tags.join(',') || 'tag:example'}`,
        },
        {
            label: 'Approve routes',
            command: `headscale nodes approve-routes ${id} -r "${node.approvedRoutes.join(',')}"`,
        },
        { label: 'Log out now', command: `headscale nodes expire ${id}` },
        {
            label: 'Set expiry',
            command: `headscale nodes expire ${id} -e 2030-01-01T00:00:00Z`,
        },
        { label: 'Disable expiry', command: `headscale nodes expire ${id} -d` },
        { label: 'Delete', command: `headscale nodes delete ${id}` },
    ];
}

export function CliEquivalent({ node }: { node: App.Data.Headscale.NodeData }) {
    return (
        <div className="grid gap-2">
            <p className="text-sm text-muted-foreground">
                The same actions for {deviceName(node)}, run on the headscale
                server.
            </p>
            <dl className="grid gap-2">
                {commandsFor(node).map(({ label, command }) => (
                    <div key={label} className="grid gap-0.5">
                        <dt className="text-xs text-muted-foreground">
                            {label}
                        </dt>
                        <dd>
                            <CopyValue
                                value={command}
                                className="text-left break-all"
                            />
                        </dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}
