import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import { DeviceExpiry } from '@/components/devices/device-time';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export function ExpiryControls({
    node,
}: {
    node: App.Data.Headscale.NodeData;
}) {
    const [localExpiry, setLocalExpiry] = useState('');
    const [confirmingLogOut, setConfirmingLogOut] = useState(false);

    const form = useForm<{
        action: App.Enums.NodeExpiryAction;
        expiry: string | null;
    }>({ action: 'log-out-now', expiry: null });

    const submit = (
        action: App.Enums.NodeExpiryAction,
        expiry: string | null = null,
    ) => {
        form.transform(() => ({ action, expiry }));
        form.post(DeviceController.expire(node.id).url, {
            preserveScroll: true,
            onSuccess: () => setLocalExpiry(''),
            onFinish: () => setConfirmingLogOut(false),
        });
    };

    return (
        <div className="grid gap-4">
            <p className="text-sm">
                Expires: <DeviceExpiry node={node} />
            </p>

            <div className="grid gap-2">
                <Label htmlFor="expiry">Set an expiry date</Label>
                <div className="flex flex-wrap items-center gap-2">
                    <Input
                        id="expiry"
                        type="datetime-local"
                        className="w-60"
                        value={localExpiry}
                        onChange={(event) => setLocalExpiry(event.target.value)}
                    />
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={form.processing || localExpiry === ''}
                        onClick={() =>
                            submit(
                                'set-date',
                                new Date(localExpiry).toISOString(),
                            )
                        }
                    >
                        Set date
                    </Button>
                </div>
                <InputError message={form.errors.expiry} />
            </div>

            <div className="flex flex-wrap gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    disabled={form.processing || !node.expiry}
                    onClick={() => submit('disable')}
                >
                    Disable expiry
                </Button>

                <Dialog
                    open={confirmingLogOut}
                    onOpenChange={setConfirmingLogOut}
                >
                    <DialogTrigger asChild>
                        <Button variant="outline" size="sm">
                            Log out now
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Log out this device?</DialogTitle>
                            <DialogDescription>
                                It will have to log in again before it can
                                reconnect.
                            </DialogDescription>
                        </DialogHeader>
                        <DialogFooter>
                            <Button
                                disabled={form.processing}
                                onClick={() => submit('log-out-now')}
                            >
                                Log out
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>

            <p className="text-xs text-muted-foreground">
                If you have not confirmed your password recently, you will be
                asked to, and then to repeat the action.
            </p>
        </div>
    );
}
