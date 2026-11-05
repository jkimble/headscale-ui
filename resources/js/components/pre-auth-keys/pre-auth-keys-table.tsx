import { EmptyState } from '@/components/empty-state';
import { Key } from 'lucide-react';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import PreAuthKeyController from '@/actions/App/Http/Controllers/PreAuthKeyController';
import { TagChips } from '@/components/devices/device-badges';
import { ExpiryTime, RelativeTime } from '@/components/devices/device-time';
import { PreAuthKeyValue } from '@/components/pre-auth-keys/pre-auth-key-value';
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

type PreAuthKey = App.Data.Headscale.PreAuthKeyData;

type Pending = {
    key: PreAuthKey;
    action: 'expire' | 'delete';
};

export function PreAuthKeysTable({ keys }: { keys: PreAuthKey[] }) {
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
                PreAuthKeyController.expire(pending.key.id).url,
                {},
                options,
            );
        } else {
            router.delete(
                PreAuthKeyController.destroy(pending.key.id).url,
                options,
            );
        }
    };

    if (keys.length === 0) {
        return (
            <EmptyState
                icon={Key}
                title="No pre-auth keys yet"
                description="Create one to add a device without an interactive login."
            />
        );
    }

    return (
        <>
            <div className="overflow-x-auto">
                <table className="w-full text-left text-sm">
                    <thead className="border-b border-border/70 bg-muted/40 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        <tr>
                            {[
                                'Key',
                                'Owner',
                                'Options',
                                'ACL tags',
                                'Expires',
                                'Created',
                            ].map((heading) => (
                                <th
                                    key={heading}
                                    scope="col"
                                    className="px-3 py-2 font-medium"
                                >
                                    {heading}
                                </th>
                            ))}
                            <th scope="col" className="px-3 py-2">
                                <span className="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {keys.map((key) => (
                            <tr
                                key={key.id}
                                className="border-b border-border/60 transition-colors last:border-0 hover:bg-accent/40"
                            >
                                <td className="px-3 py-2">
                                    <PreAuthKeyValue preAuthKey={key} />
                                </td>
                                <td className="px-3 py-2">
                                    {key.user?.name ?? 'Tags only'}
                                </td>
                                <td className="px-3 py-2">
                                    <span className="flex flex-wrap gap-1">
                                        {key.reusable && (
                                            <Badge variant="secondary">
                                                Reusable
                                            </Badge>
                                        )}
                                        {key.ephemeral && (
                                            <Badge variant="secondary">
                                                Ephemeral
                                            </Badge>
                                        )}
                                        {key.used && (
                                            <Badge variant="outline">
                                                Used
                                            </Badge>
                                        )}
                                    </span>
                                </td>
                                <td className="px-3 py-2">
                                    <TagChips tags={key.aclTags} />
                                </td>
                                <td className="px-3 py-2 whitespace-nowrap">
                                    <ExpiryTime
                                        expiry={key.expiration}
                                        status={key.expiryStatus}
                                    />
                                </td>
                                <td className="px-3 py-2 whitespace-nowrap">
                                    {key.createdAt ? (
                                        <RelativeTime
                                            timestamp={key.createdAt}
                                        />
                                    ) : (
                                        '—'
                                    )}
                                </td>
                                <td className="px-3 py-2">
                                    <span className="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={
                                                key.expiryStatus === 'expired'
                                            }
                                            onClick={() =>
                                                setPending({
                                                    key,
                                                    action: 'expire',
                                                })
                                            }
                                        >
                                            Expire
                                        </Button>
                                        <Button
                                            variant="destructive"
                                            size="sm"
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
                                </td>
                            </tr>
                        ))}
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
                            It will stop working for new devices. Devices it
                            already registered stay connected.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="ghost"
                            onClick={() => setPending(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant={
                                pending?.action === 'delete'
                                    ? 'destructive'
                                    : 'default'
                            }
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
