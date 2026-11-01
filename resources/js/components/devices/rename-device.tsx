import { useForm } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { useState } from 'react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Props = {
    nodeId: string;
    name: string;
};

export function RenameDevice({ nodeId, name }: Props) {
    const [editing, setEditing] = useState(false);
    const form = useForm({ name });

    if (!editing) {
        return (
            <div className="flex items-center gap-2">
                <h1 className="text-xl font-semibold">{name}</h1>
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-7"
                    aria-label="Rename device"
                    onClick={() => setEditing(true)}
                >
                    <Pencil className="size-3.5" />
                </Button>
            </div>
        );
    }

    return (
        <form
            className="grid gap-1"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(DeviceController.rename(nodeId).url, {
                    preserveScroll: true,
                    onSuccess: () => setEditing(false),
                });
            }}
        >
            <div className="flex items-center gap-2">
                <Input
                    aria-label="Device name"
                    className="h-9 w-64"
                    autoFocus
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                />
                <Button type="submit" size="sm" disabled={form.processing}>
                    Save
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => {
                        form.reset();
                        form.clearErrors();
                        setEditing(false);
                    }}
                >
                    Cancel
                </Button>
            </div>
            <InputError message={form.errors.name} />
        </form>
    );
}
