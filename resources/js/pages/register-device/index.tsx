import { Head, useForm } from '@inertiajs/react';
import RegisterDeviceController from '@/actions/App/Http/Controllers/RegisterDeviceController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';

type Props = {
    users?: App.Data.Headscale.UserData[];
};

function Code({ children }: { children: string }) {
    return (
        <code className="rounded bg-muted px-1 py-0.5 font-mono text-xs break-all">
            {children}
        </code>
    );
}

function RegisterForm({ users }: Props) {
    const form = useForm({ authId: '', user: '' });

    return (
        <form
            className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(RegisterDeviceController.register().url, {
                    preserveScroll: true,
                    onSuccess: () => form.reset(),
                });
            }}
        >
            <div className="grid gap-1">
                <h2 className="font-medium">Register a device</h2>
                <p className="text-sm text-muted-foreground">
                    Headscale can&apos;t list devices that are waiting, so this
                    starts on the device. Run{' '}
                    <Code>tailscale up --login-server &lt;your server&gt;</Code>{' '}
                    and it opens or prints a link. Paste that link here, or just
                    the auth ID in it, which starts with{' '}
                    <Code>hskey-authreq-</Code>.
                </p>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="register-auth-id">Link or auth ID</Label>
                <Input
                    id="register-auth-id"
                    autoComplete="off"
                    value={form.data.authId}
                    onChange={(event) =>
                        form.setData('authId', event.target.value)
                    }
                />
                <InputError message={form.errors.authId} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="register-user">User</Label>
                {users ? (
                    <Select
                        value={form.data.user}
                        onValueChange={(value) => form.setData('user', value)}
                    >
                        <SelectTrigger id="register-user" className="w-full">
                            <SelectValue placeholder="Choose a user" />
                        </SelectTrigger>
                        <SelectContent>
                            {users.map((user) => (
                                <SelectItem key={user.id} value={user.name}>
                                    {user.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                ) : (
                    <Skeleton className="h-9 w-full" />
                )}
                <InputError message={form.errors.user} />
                <p className="text-sm text-muted-foreground">
                    If the device asked for tags, this user must be allowed to
                    apply them, and the device then belongs to those tags
                    instead of the user.
                </p>
            </div>

            <div>
                <Button type="submit" disabled={form.processing}>
                    Register device
                </Button>
            </div>
        </form>
    );
}

function DecisionForm() {
    const form = useForm({ authId: '' });

    const decide = (
        route:
            | typeof RegisterDeviceController.approve
            | typeof RegisterDeviceController.reject,
    ) => {
        form.post(route().url, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <form
            className="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            onSubmit={(event) => event.preventDefault()}
        >
            <div className="grid gap-1">
                <h2 className="font-medium">Approve or reject a request</h2>
                <p className="text-sm text-muted-foreground">
                    Some requests only need a yes or no, such as a Tailscale SSH
                    connection under a rule with the <Code>check</Code> action.
                    Paste the link or auth ID shown with the request. A new
                    device needs the form above instead, because it has no owner
                    yet.
                </p>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="decision-auth-id">Link or auth ID</Label>
                <Input
                    id="decision-auth-id"
                    autoComplete="off"
                    value={form.data.authId}
                    onChange={(event) =>
                        form.setData('authId', event.target.value)
                    }
                />
                <InputError message={form.errors.authId} />
            </div>

            <div className="flex gap-2">
                <Button
                    type="button"
                    disabled={form.processing}
                    onClick={() => decide(RegisterDeviceController.approve)}
                >
                    Approve
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    disabled={form.processing}
                    onClick={() => decide(RegisterDeviceController.reject)}
                >
                    Reject
                </Button>
            </div>
        </form>
    );
}

export default function RegisterDeviceIndex({ users }: Props) {
    return (
        <>
            <Head title="Register a device" />
            <div className="flex max-w-3xl flex-col gap-4 p-4">
                <h1 className="text-lg font-semibold">Register a device</h1>
                <RegisterForm users={users} />
                <DecisionForm />
            </div>
        </>
    );
}

RegisterDeviceIndex.layout = {
    breadcrumbs: [
        { title: 'Register a device', href: RegisterDeviceController.index() },
    ],
};
