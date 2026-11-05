import { EmptyState } from '@/components/empty-state';
import { KeyRound } from 'lucide-react';
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ApiKeyController from '@/actions/App/Http/Controllers/ApiKeyController';
import { ExpiryTime, RelativeTime } from '@/components/devices/device-time';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type ApiKey = App.Data.Headscale.ApiKeyData;

type Pending = {
    key: ApiKey;
    action: 'expire' | 'delete';
};

type Props = {
    keys: ApiKey[];
    inUsePrefix: string | null;
};

const headings = ['Prefix', 'Created', 'Last seen', 'Expires', ''];

export function ApiKeysTable({ keys, inUsePrefix }: Props) {
    const { errors } = usePage().props as {
        errors: { apiKey?: string };
    };
    const [pending, setPending] = useState<Pending | null>(null);
    const [processing, setProcessing] = useState(false);

    const confirm = () => {
        if (!pending) {
            return;
        }

        const options = {
            preserveScroll: true,
            onFinish: () => {
                setProcessing(false);
                setPending(null);
            },
        };

        setProcessing(true);

        if (pending.action === 'expire') {
            router.post(
                ApiKeyController.expire(pending.key.id).url,
                {},
                options,
            );
        } else {
            router.delete(
                ApiKeyController.destroy(pending.key.id).url,
                options,
            );
        }
    };

    if (keys.length === 0) {
        return (
            <EmptyState
                icon={KeyRound}
                title="No API keys yet"
                description="Create one to give another tool access to headscale."
            />
        );
    }

    return (
        <>
            <InputError message={errors.apiKey} className="mb-2" />

            <div className="overflow-x-auto">
                <table className="w-full text-left text-sm">
                    <thead className="border-b border-border/70 bg-muted/40 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        <tr>
                            {headings.map((heading) => (
                                <th
                                    key={heading}
                                    className="px-3 py-2.5 font-semibold whitespace-nowrap"
                                >
                                    {heading}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {keys.map((key) => {
                            const isInUse = key.prefix === inUsePrefix;
                            const isExpired = key.expiryStatus === 'expired';

                            return (
                                <tr
                                    key={key.id}
                                    className="border-b border-border/60 transition-colors last:border-0 hover:bg-accent/40"
                                >
                                    <td className="px-3 py-2.5 whitespace-nowrap">
                                        <span className="flex items-center gap-2">
                                            <code className="font-mono text-xs">
                                                {key.prefix}
                                            </code>
                                            {isInUse && (
                                                <Badge variant="secondary">
                                                    Used by this app
                                                </Badge>
                                            )}
                                        </span>
                                    </td>
                                    <td className="px-3 py-2.5 whitespace-nowrap">
                                        {key.createdAt ? (
                                            <RelativeTime
                                                timestamp={key.createdAt}
                                            />
                                        ) : (
                                            '—'
                                        )}
                                    </td>
                                    <td className="px-3 py-2.5 whitespace-nowrap">
                                        {key.lastSeen ? (
                                            <RelativeTime
                                                timestamp={key.lastSeen}
                                            />
                                        ) : (
                                            <span className="text-muted-foreground">
                                                Not reported
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-3 py-2.5 whitespace-nowrap">
                                        <ExpiryTime
                                            expiry={key.expiration}
                                            status={key.expiryStatus}
                                        />
                                    </td>
                                    <td className="px-3 py-2.5 whitespace-nowrap">
                                        {!isInUse && (
                                            <span className="flex justify-end gap-2">
                                                {!isExpired && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            setPending({
                                                                key,
                                                                action: 'expire',
                                                            })
                                                        }
                                                    >
                                                        Expire
                                                    </Button>
                                                )}
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setPending({
                                                            key,
                                                            action: 'delete',
                                                        })
                                                    }
                                                >
                                                    Delete
                                                </Button>
                                            </span>
                                        )}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            <Dialog
                open={pending !== null}
                onOpenChange={(open) => !open && setPending(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {pending?.action === 'expire'
                                ? 'Expire this key?'
                                : 'Delete this key?'}
                        </DialogTitle>
                        <DialogDescription>
                            Anything using {pending?.key.prefix} loses access to
                            headscale straight away.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setPending(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            disabled={processing}
                            onClick={confirm}
                        >
                            {pending?.action === 'expire' ? 'Expire' : 'Delete'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
