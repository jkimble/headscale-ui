import { useState } from 'react';
import { PolicyDiff } from '@/components/policy/policy-diff';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useNow } from '@/hooks/use-now';
import { formatAbsolute, formatRelative } from '@/lib/time';

type Props = {
    policy: App.Data.Headscale.PolicySnapshotData;
    versions: App.Data.PolicyVersionData[];
    onRestore: (version: App.Data.PolicyVersionData) => void;
};

export function PolicyHistory({ policy, versions, onRestore }: Props) {
    const now = useNow();
    const [comparingId, setComparingId] = useState<number | null>(null);

    if (versions.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No versions yet. Your first save here adds one, and keeps a copy
                of the policy it replaces.
            </p>
        );
    }

    return (
        <div className="grid grid-cols-1 gap-2">
            <p className="text-sm text-muted-foreground">
                Headscale keeps only the current policy, so this history lives
                in this app and survives a reset of the headscale server.
            </p>

            <ul className="grid gap-2">
                {versions.map((version) => {
                    const isCurrent = version.body === policy.body;
                    const isComparing = comparingId === version.id;

                    return (
                        <li
                            key={version.id}
                            className="grid gap-3 rounded-xl border border-sidebar-border/70 p-3 dark:border-sidebar-border"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="min-w-0">
                                    <p className="flex flex-wrap items-center gap-2 text-sm font-medium">
                                        <span
                                            title={formatAbsolute(
                                                version.createdAt,
                                            )}
                                        >
                                            {formatRelative(
                                                version.createdAt,
                                                now,
                                            )}
                                        </span>
                                        {isCurrent && <Badge>Current</Badge>}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {version.author ?? 'Outside this app'}
                                        {version.note
                                            ? ` · ${version.note}`
                                            : ''}
                                    </p>
                                </div>

                                {!isCurrent && (
                                    <div className="flex gap-2">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                setComparingId(
                                                    isComparing
                                                        ? null
                                                        : version.id,
                                                )
                                            }
                                        >
                                            {isComparing
                                                ? 'Hide changes'
                                                : 'View changes'}
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            disabled={!policy.isEditable}
                                            onClick={() => onRestore(version)}
                                        >
                                            Restore
                                        </Button>
                                    </div>
                                )}
                            </div>

                            {isComparing && (
                                <div className="grid gap-1">
                                    <p className="text-xs text-muted-foreground">
                                        From this version to the current policy.
                                    </p>
                                    <PolicyDiff
                                        original={version.body}
                                        modified={policy.body}
                                    />
                                </div>
                            )}
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
