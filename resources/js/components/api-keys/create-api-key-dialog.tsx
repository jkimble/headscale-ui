import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import ApiKeyController from '@/actions/App/Http/Controllers/ApiKeyController';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { keyExpiryOptions } from '@/lib/key-expiry';

type Props = {
    onCreated: (secret: string) => void;
};

export function CreateApiKeyDialog({ onCreated }: Props) {
    const [open, setOpen] = useState(false);
    const form = useForm<{
        expiry: App.Enums.KeyExpiryPreset;
        customExpiry: string;
    }>({ expiry: '90d', customExpiry: '' });

    const submit = () => {
        form.transform((data) => ({
            ...data,
            customExpiry:
                data.expiry === 'custom' && data.customExpiry
                    ? new Date(data.customExpiry).toISOString()
                    : null,
        }));

        form.post(ApiKeyController.store().url, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => {
                const { createdApiKey } = page.flash as {
                    createdApiKey?: string;
                };

                if (createdApiKey) {
                    onCreated(createdApiKey);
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
                        <DialogTitle>Create an API key</DialogTitle>
                        <DialogDescription>
                            API keys have full admin access to headscale, so
                            prefer a short expiry.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor="api-key-expiry">Expires</Label>
                        <Select
                            value={form.data.expiry}
                            onValueChange={(value) =>
                                form.setData(
                                    'expiry',
                                    value as App.Enums.KeyExpiryPreset,
                                )
                            }
                        >
                            <SelectTrigger
                                id="api-key-expiry"
                                className="w-full"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {keyExpiryOptions.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.expiry} />
                    </div>

                    {form.data.expiry === 'custom' && (
                        <div className="grid gap-2">
                            <Label htmlFor="api-key-custom-expiry">Date</Label>
                            <Input
                                id="api-key-custom-expiry"
                                type="datetime-local"
                                value={form.data.customExpiry}
                                onChange={(event) =>
                                    form.setData(
                                        'customExpiry',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={form.errors.customExpiry} />
                        </div>
                    )}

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
