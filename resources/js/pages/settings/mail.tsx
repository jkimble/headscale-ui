import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import MailController from '@/actions/App/Http/Controllers/Settings/MailController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { edit } from '@/routes/mail';

type Props = {
    source: 'environment' | 'saved';
    host: string;
    port: number;
    username: string | null;
    hasPassword: boolean;
    fromAddress: string;
    fromName: string;
    digestTo: string | null;
    digestDays: number;
    digestSchedule: string;
};

const providers = [
    { value: 'mailgun', label: 'Mailgun', host: 'smtp.mailgun.org' },
    { value: 'mailgun-eu', label: 'Mailgun (EU)', host: 'smtp.eu.mailgun.org' },
];

function providerFor(host: string): string {
    return providers.find((item) => item.host === host)?.value ?? 'other';
}

export default function MailSettings({
    source,
    host,
    port,
    username,
    hasPassword,
    fromAddress,
    fromName,
    digestTo,
    digestDays,
    digestSchedule,
}: Props) {
    const form = useForm({
        host,
        port,
        username: username ?? '',
        password: '',
        fromAddress,
        fromName,
        digestTo: digestTo ?? '',
        digestDays,
    });
    const testForm = useForm({ to: digestTo ?? '' });
    const [isResetting, setIsResetting] = useState(false);

    const save = (event: React.FormEvent) => {
        event.preventDefault();

        form.put(MailController.update().url, {
            preserveScroll: true,
            onSuccess: () => form.reset('password'),
        });
    };

    const sendTest = (event: React.FormEvent) => {
        event.preventDefault();

        testForm.post(MailController.test().url, { preserveScroll: true });
    };

    const chooseProvider = (value: string) => {
        const provider = providers.find((item) => item.value === value);

        if (provider) {
            form.setData({ ...form.data, host: provider.host, port: 587 });
        }
    };

    const reset = () => {
        router.delete(MailController.destroy().url, {
            preserveScroll: true,
            onFinish: () => setIsResetting(false),
        });
    };

    return (
        <>
            <Head title="Mail settings" />

            <h1 className="sr-only">Mail settings</h1>

            <div className="space-y-8">
                <form onSubmit={save} className="space-y-6">
                    <Heading
                        variant="small"
                        title="Mail server"
                        description={
                            source === 'saved'
                                ? 'These saved settings replace the MAIL_ values in your environment.'
                                : "This is using your environment's MAIL_ values. Saving here replaces them."
                        }
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="provider">Provider</Label>
                        <Select
                            value={providerFor(form.data.host)}
                            onValueChange={chooseProvider}
                        >
                            <SelectTrigger id="provider">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {providers.map((provider) => (
                                    <SelectItem
                                        key={provider.value}
                                        value={provider.value}
                                    >
                                        {provider.label}
                                    </SelectItem>
                                ))}
                                <SelectItem value="other">
                                    Other SMTP
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-[1fr_7rem]">
                        <div className="grid gap-2">
                            <Label htmlFor="host">SMTP host</Label>
                            <Input
                                id="host"
                                value={form.data.host}
                                onChange={(event) =>
                                    form.setData('host', event.target.value)
                                }
                                required
                            />
                            <InputError message={form.errors.host} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="port">Port</Label>
                            <Input
                                id="port"
                                type="number"
                                min={1}
                                max={65535}
                                value={form.data.port}
                                onChange={(event) =>
                                    form.setData(
                                        'port',
                                        Number(event.target.value),
                                    )
                                }
                                required
                            />
                            <InputError message={form.errors.port} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="username">Username</Label>
                        <Input
                            id="username"
                            autoComplete="off"
                            value={form.data.username}
                            onChange={(event) =>
                                form.setData('username', event.target.value)
                            }
                        />
                        <InputError message={form.errors.username} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="smtp-password">Password</Label>
                        <Input
                            id="smtp-password"
                            type="password"
                            autoComplete="new-password"
                            placeholder={
                                hasPassword
                                    ? 'Saved. Leave blank to keep it'
                                    : 'None set'
                            }
                            value={form.data.password}
                            onChange={(event) =>
                                form.setData('password', event.target.value)
                            }
                        />
                        <InputError message={form.errors.password} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="from-address">From address</Label>
                            <Input
                                id="from-address"
                                type="email"
                                value={form.data.fromAddress}
                                onChange={(event) =>
                                    form.setData(
                                        'fromAddress',
                                        event.target.value,
                                    )
                                }
                                required
                            />
                            <InputError message={form.errors.fromAddress} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="from-name">From name</Label>
                            <Input
                                id="from-name"
                                value={form.data.fromName}
                                onChange={(event) =>
                                    form.setData('fromName', event.target.value)
                                }
                                required
                            />
                            <InputError message={form.errors.fromName} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-[1fr_7rem]">
                        <div className="grid gap-2">
                            <Label htmlFor="digest-to">Send digests to</Label>
                            <Input
                                id="digest-to"
                                type="email"
                                placeholder="Leave blank to turn digests off"
                                value={form.data.digestTo}
                                onChange={(event) =>
                                    form.setData('digestTo', event.target.value)
                                }
                            />
                            <InputError message={form.errors.digestTo} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="digest-days">Days ahead</Label>
                            <Input
                                id="digest-days"
                                type="number"
                                min={1}
                                max={365}
                                value={form.data.digestDays}
                                onChange={(event) =>
                                    form.setData(
                                        'digestDays',
                                        Number(event.target.value),
                                    )
                                }
                                required
                            />
                            <InputError message={form.errors.digestDays} />
                        </div>
                    </div>

                    <p className="text-sm text-muted-foreground">
                        Digests go out daily at {digestSchedule}, and only when
                        something expires within that many days. Set
                        SCHEDULE_TIMEZONE in your environment to change the
                        timezone.
                    </p>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            disabled={form.processing}
                            data-test="save-mail-settings"
                        >
                            Save
                        </Button>
                        {source === 'saved' && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setIsResetting(true)}
                            >
                                Use environment settings
                            </Button>
                        )}
                    </div>
                </form>

                <form onSubmit={sendTest} className="space-y-4">
                    <Heading
                        variant="small"
                        title="Send a test email"
                        description="This uses the saved settings, so save any changes first."
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="test-to">Send to</Label>
                        <Input
                            id="test-to"
                            type="email"
                            value={testForm.data.to}
                            onChange={(event) =>
                                testForm.setData('to', event.target.value)
                            }
                            required
                        />
                        <InputError message={testForm.errors.to} />
                    </div>

                    <Button
                        variant="outline"
                        disabled={testForm.processing || form.isDirty}
                    >
                        Send test email
                    </Button>
                </form>
            </div>

            <Dialog open={isResetting} onOpenChange={setIsResetting}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Use environment settings?</DialogTitle>
                        <DialogDescription>
                            This deletes the mail server and password saved
                            here. Mail then uses the MAIL_ values in your
                            environment.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setIsResetting(false)}
                        >
                            Cancel
                        </Button>
                        <Button variant="destructive" onClick={reset}>
                            Delete saved settings
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

MailSettings.layout = {
    breadcrumbs: [{ title: 'Mail settings', href: edit() }],
};
