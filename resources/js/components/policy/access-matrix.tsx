import { useState } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    matrix: App.Data.Headscale.AccessMatrixData;
};

type Selection = { sourceId: string; destinationId: string };

function shortPorts(ports: string[]): string {
    if (ports.includes('*')) {
        return 'All';
    }

    return ports.length > 2 ? `${ports.length} ports` : ports.join(', ');
}

function fullPorts(ports: string[]): string {
    return ports.includes('*') ? 'every port' : `ports ${ports.join(', ')}`;
}

function detailFor(
    cell: App.Data.Headscale.AccessMatrixCellData | undefined,
    source: string,
    destination: string,
): string {
    if (!cell) {
        return `${source} can't start a connection to ${destination}.`;
    }

    const rules =
        cell.ruleNumbers.length > 0
            ? ` Allowed by rule ${cell.ruleNumbers.join(', ')}.`
            : '';

    return `${source} can reach ${destination} on ${fullPorts(cell.ports)}.${rules}`;
}

export function AccessMatrix({ matrix }: Props) {
    const [selection, setSelection] = useState<Selection | null>(null);

    const cells = new Map(
        matrix.cells.map((cell) => [
            `${cell.sourceId}:${cell.destinationId}`,
            cell,
        ]),
    );
    const nameOf = (id: string) =>
        matrix.nodes.find((node) => node.id === id)?.name ?? id;

    if (matrix.nodes.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                There are no devices to show.
            </p>
        );
    }

    return (
        <div className="grid grid-cols-1 gap-3">
            <p className="text-sm text-muted-foreground">
                {matrix.allowsEverything
                    ? 'This policy has no acls or grants section, so every device can reach every other device. '
                    : ''}
                Read across a row: that device can start connections to the
                columns marked. Select a cell for the details. Subnets and exit
                nodes aren&apos;t shown here, but the Rules tab lists them.
            </p>

            <div className="overflow-x-auto rounded-xl border border-border/70 bg-card surface-raised">
                <table className="w-full border-collapse text-sm">
                    <thead className="bg-muted/40 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        <tr>
                            <th className="sticky left-0 z-10 bg-muted/40 px-3 py-2.5 text-left font-semibold">
                                From ↓ To →
                            </th>
                            {matrix.nodes.map((node) => (
                                <th
                                    key={node.id}
                                    scope="col"
                                    className="px-3 py-2.5 text-left font-semibold whitespace-nowrap"
                                >
                                    {node.name}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {matrix.nodes.map((source) => (
                            <tr
                                key={source.id}
                                className="border-t border-border/60"
                            >
                                <th
                                    scope="row"
                                    className="sticky left-0 z-10 bg-card px-3 py-2.5 text-left font-medium whitespace-nowrap"
                                >
                                    {source.name}
                                    <span className="block text-xs font-normal text-muted-foreground">
                                        {source.owner ?? source.tags.join(', ')}
                                    </span>
                                </th>

                                {matrix.nodes.map((destination) => {
                                    const cell = cells.get(
                                        `${source.id}:${destination.id}`,
                                    );

                                    if (source.id === destination.id) {
                                        return (
                                            <td
                                                key={destination.id}
                                                className="bg-muted/40 p-1"
                                            />
                                        );
                                    }

                                    const isSelected =
                                        selection?.sourceId === source.id &&
                                        selection.destinationId ===
                                            destination.id;

                                    return (
                                        <td
                                            key={destination.id}
                                            className="p-1"
                                        >
                                            <button
                                                type="button"
                                                aria-pressed={isSelected}
                                                aria-label={detailFor(
                                                    cell,
                                                    source.name,
                                                    destination.name,
                                                )}
                                                onClick={() =>
                                                    setSelection({
                                                        sourceId: source.id,
                                                        destinationId:
                                                            destination.id,
                                                    })
                                                }
                                                className={cn(
                                                    'w-full min-w-16 rounded-md px-2 py-1 text-left whitespace-nowrap',
                                                    cell
                                                        ? 'bg-primary/12 font-medium text-foreground'
                                                        : 'text-muted-foreground',
                                                    isSelected &&
                                                        'ring-2 ring-ring',
                                                )}
                                            >
                                                {cell
                                                    ? shortPorts(cell.ports)
                                                    : '—'}
                                            </button>
                                        </td>
                                    );
                                })}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            {selection && (
                <p className="text-sm" aria-live="polite">
                    {detailFor(
                        cells.get(
                            `${selection.sourceId}:${selection.destinationId}`,
                        ),
                        nameOf(selection.sourceId),
                        nameOf(selection.destinationId),
                    )}
                </p>
            )}
        </div>
    );
}
