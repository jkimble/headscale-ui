import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import PolicyController from '@/actions/App/Http/Controllers/PolicyController';
import PreAuthKeyController from '@/actions/App/Http/Controllers/PreAuthKeyController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type Props = {
    users?: App.Data.Headscale.UserData[];
    tagCatalog?: App.Data.Headscale.TagCatalogData;
    onCreated: (enrollment: App.Data.Headscale.EnrollmentData) => void;
};

const NO_USER = 'none';

const expiryOptions: { value: App.Enums.KeyExpiryPreset; label: string }[] = [
    { value: '1h', label: '1 hour' },
    { value: '1d', label: '1 day' },
    { value: '7d', label: '7 days' },
    { value: '30d', label: '30 days' },
    { value: '90d', label: '90 days' },
    { value: 'custom', label: 'Custom date' },
    { value: 'never', label: 'Never (100 years)' },
];

export function CreateKeyDialog({ users, tagCatalog, onCreated }: Props) {
    const [open, setOpen] = useState(false);

    const form = useForm<{
        userId: string;
        reusable: boolean;
        ephemeral: boolean;
        expiry: App.Enums.KeyExpiryPreset;
        customExpiry: string;
        aclTags: string[];
    }>({
        userId: '',
        reusable: false,
        ephemeral: false,
        expiry: '1d',
        customExpiry: '',
        aclTags: [],
    });

    const errors = form.errors as Record<string, string | undefined>;
    const tagError =
        errors.aclTags ??
        Object.entries(errors).find(([key]) => key.startsWith('aclTags.'))?.[1];

    const toggleTag = (tag: string, checked: boolean) => {
        form.setData(
            'aclTags',
            checked
                ? [...form.data.aclTags, tag]
                : form.data.aclTags.filter((item) => item !== tag),
        );
    };

    const submit = () => {
        form.transform((data) => ({
            ...data,
            userId:
                data.userId === '' || data.userId === NO_USER
                    ? null
                    : data.userId,
            customExpiry:
                data.expiry === 'custom' && data.customExpiry
                    ? new Date(data.customExpiry).toISOString()
                    : null,
        }));

        form.post(PreAuthKeyController.store().url, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => {
                const { enrollment } = page.flash as {
                    enrollment?: App.Data.Headscale.EnrollmentData;
                };

                if (enrollment) {
                    onCreated(enrollment);
                }

                setOpen(false);
                form.reset();
            },
        });
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (!next) {
                    form.reset();
                    form.clearErrors();
                }
            }}
        >
            <DialogTrigger asChild>
                <Button size="sm">Create key</Button>
            </DialogTrigger>
            <DialogContent>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit();
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>Create a pre-auth key</DialogTitle>
                        <DialogDescription>
                            A device can use this key to join without a login.
                            The full key is shown once, right after you create
                            it.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor="key-user">User</Label>
                        <Select
                            value={form.data.userId}
                            onValueChange={(value) =>
                                form.setData('userId', value)
                            }
                        >
                            <SelectTrigger id="key-user" className="w-full">
                                <SelectValue placeholder="Choose a user" />
                            </SelectTrigger>
                            <SelectContent>
                                {users?.map((user) => (
                                    <SelectItem key={user.id} value={user.id}>
                                        {user.name}
                                    </SelectItem>
                                ))}
                                <SelectItem value={NO_USER}>
                                    No user (tagged devices only)
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.userId} />
                    </div>

                    <div className="grid gap-2">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="key-reusable"
                                checked={form.data.reusable}
                                onCheckedChange={(checked) =>
                                    form.setData('reusable', checked === true)
                                }
                            />
                            <Label htmlFor="key-reusable">
                                Reusable, for more than one device
                            </Label>
                        </div>
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="key-ephemeral"
                                checked={form.data.ephemeral}
                                onCheckedChange={(checked) =>
                                    form.setData('ephemeral', checked === true)
                                }
                            />
                            <Label htmlFor="key-ephemeral">
                                Ephemeral, removed when offline
                            </Label>
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="key-expiry">Expires</Label>
                        <Select
                            value={form.data.expiry}
                            onValueChange={(value) =>
                                form.setData(
                                    'expiry',
                                    value as App.Enums.KeyExpiryPreset,
                                )
                            }
                        >
                            <SelectTrigger id="key-expiry" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {expiryOptions.map(({ value, label }) => (
                                    <SelectItem key={value} value={value}>
                                        {label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {form.data.expiry === 'custom' && (
                            <Input
                                type="datetime-local"
                                aria-label="Custom expiry date"
                                value={form.data.customExpiry}
                                onChange={(event) =>
                                    form.setData(
                                        'customExpiry',
                                        event.target.value,
                                    )
                                }
                            />
                        )}
                        <InputError message={form.errors.customExpiry} />
                    </div>

                    <div className="grid gap-2">
                        <span className="text-sm font-medium">ACL tags</span>
                        {tagCatalog?.tags.length ? (
                            tagCatalog.tags.map((tag) => (
                                <div
                                    key={tag}
                                    className="flex items-center gap-2"
                                >
                                    <Checkbox
                                        id={`key-tag-${tag}`}
                                        checked={form.data.aclTags.includes(
                                            tag,
                                        )}
                                        onCheckedChange={(checked) =>
                                            toggleTag(tag, checked === true)
                                        }
                                    />
                                    <Label htmlFor={`key-tag-${tag}`}>
                                        {tag}
                                    </Label>
                                </div>
                            ))
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                No tags are declared. A tag has to be in the{' '}
                                <Link
                                    href={PolicyController.index()}
                                    className="underline"
                                >
                                    policy&apos;s tagOwners
                                </Link>{' '}
                                before a key can use it.
                            </p>
                        )}
                        <InputError message={tagError} />
                    </div>

                    <DialogFooter>
                        <Button type="submit" disabled={form.processing}>
                            Create key
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
