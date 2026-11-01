import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import UserController from '@/actions/App/Http/Controllers/UserController';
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

type User = App.Data.Headscale.UserData;

export function CreateUserDialog() {
    const [open, setOpen] = useState(false);
    const form = useForm({
        name: '',
        displayName: '',
        email: '',
        pictureUrl: '',
    });

    const fields = [
        { name: 'name', label: 'Name', type: 'text' },
        { name: 'displayName', label: 'Display name', type: 'text' },
        { name: 'email', label: 'Email', type: 'email' },
        { name: 'pictureUrl', label: 'Picture URL', type: 'url' },
    ] as const;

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
                <Button size="sm">Create user</Button>
            </DialogTrigger>
            <DialogContent>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(UserController.store().url, {
                            preserveScroll: true,
                            onSuccess: () => {
                                setOpen(false);
                                form.reset();
                            },
                        });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>Create a user</DialogTitle>
                        <DialogDescription>
                            Only the name is required. It starts with a letter
                            and can use letters, numbers, dots, hyphens,
                            underscores and one @.
                        </DialogDescription>
                    </DialogHeader>
                    {fields.map(({ name, label, type }) => (
                        <div key={name} className="grid gap-2">
                            <Label htmlFor={`user-${name}`}>{label}</Label>
                            <Input
                                id={`user-${name}`}
                                type={type}
                                autoComplete="off"
                                value={form.data[name]}
                                onChange={(event) =>
                                    form.setData(name, event.target.value)
                                }
                            />
                            <InputError message={form.errors[name]} />
                        </div>
                    ))}
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing}>
                            Create user
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export function RenameUserDialog({ user }: { user: User }) {
    const [open, setOpen] = useState(false);
    const form = useForm({ name: user.name });

    if (user.provider) {
        return (
            <Button
                variant="outline"
                size="sm"
                disabled
                title="This user comes from your identity provider, and headscale refuses to rename those users."
            >
                Rename
            </Button>
        );
    }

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
                <Button variant="outline" size="sm">
                    Rename
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(UserController.rename(user.id).url, {
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                        });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>Rename {user.name}</DialogTitle>
                        <DialogDescription>
                            Policies that name this user will need updating to
                            match.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="rename-user">New name</Label>
                        <Input
                            id="rename-user"
                            autoComplete="off"
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing}>
                            Rename
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

type DeleteProps = {
    user: User;
    deviceCount: number;
    preAuthKeyCount: number;
};

export function DeleteUserDialog({
    user,
    deviceCount,
    preAuthKeyCount,
}: DeleteProps) {
    const form = useForm({ confirmation: '' });

    return (
        <Dialog
            onOpenChange={(open) => {
                if (!open) {
                    form.reset();
                    form.clearErrors();
                }
            }}
        >
            <DialogTrigger asChild>
                <Button variant="destructive" size="sm">
                    Delete
                </Button>
            </DialogTrigger>
            <DialogContent>
                {deviceCount > 0 ? (
                    <DialogHeader>
                        <DialogTitle>{user.name} still has devices</DialogTitle>
                        <DialogDescription>
                            Headscale will not delete a user who owns devices.
                            Delete their {deviceCount}{' '}
                            {deviceCount === 1 ? 'device' : 'devices'} first.
                            Headscale cannot move devices to another user.
                        </DialogDescription>
                    </DialogHeader>
                ) : (
                    <form
                        className="grid gap-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.delete(UserController.destroy(user.id).url);
                        }}
                    >
                        <DialogHeader>
                            <DialogTitle>Delete {user.name}?</DialogTitle>
                            <DialogDescription>
                                This cannot be undone.{' '}
                                {preAuthKeyCount > 0 &&
                                    `Their ${preAuthKeyCount} pre-auth ${preAuthKeyCount === 1 ? 'key' : 'keys'} will be deleted too. `}
                                If you have not confirmed your password
                                recently, you will be asked to, and then to
                                repeat this.
                            </DialogDescription>
                        </DialogHeader>
                        <div className="grid gap-2">
                            <Label htmlFor="delete-user-confirmation">
                                Type <strong>{user.name}</strong> to confirm
                            </Label>
                            <Input
                                id="delete-user-confirmation"
                                autoComplete="off"
                                value={form.data.confirmation}
                                onChange={(event) =>
                                    form.setData(
                                        'confirmation',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={form.errors.confirmation} />
                        </div>
                        <DialogFooter>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={
                                    form.processing ||
                                    form.data.confirmation !== user.name
                                }
                            >
                                Delete
                            </Button>
                        </DialogFooter>
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}
