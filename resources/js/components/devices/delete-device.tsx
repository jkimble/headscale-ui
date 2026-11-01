import { useForm } from '@inertiajs/react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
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

type Props = {
    nodeId: string;
    name: string;
};

export function DeleteDevice({ nodeId, name }: Props) {
    const form = useForm({ confirmation: '' });

    return (
        <Dialog onOpenChange={(open) => !open && form.reset()}>
            <DialogTrigger asChild>
                <Button variant="destructive" size="sm">
                    Delete device
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.delete(DeviceController.destroy(nodeId).url);
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>Delete {name}?</DialogTitle>
                        <DialogDescription>
                            This removes the device from headscale and cannot be
                            undone. It would have to register again to rejoin.
                            If you have not confirmed your password recently,
                            you will be asked to, and then to repeat this.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="delete-confirmation">
                            Type <strong>{name}</strong> to confirm
                        </Label>
                        <Input
                            id="delete-confirmation"
                            autoComplete="off"
                            value={form.data.confirmation}
                            onChange={(event) =>
                                form.setData('confirmation', event.target.value)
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
                                form.data.confirmation !== name
                            }
                        >
                            Delete
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
