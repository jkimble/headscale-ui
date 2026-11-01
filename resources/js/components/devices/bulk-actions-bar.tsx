import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import DeviceBulkController from '@/actions/App/Http/Controllers/DeviceBulkController';
import PolicyController from '@/actions/App/Http/Controllers/PolicyController';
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
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';

type Node = App.Data.Headscale.NodeData;

type Props = {
    nodes: Node[];
    tagCatalog?: App.Data.Headscale.TagCatalogData;
    onClear: () => void;
};

export function BulkActionsBar({ nodes, tagCatalog, onClear }: Props) {
    const [dialog, setDialog] = useState<'expire' | 'delete' | null>(null);
    const [confirmation, setConfirmation] = useState('');
    const [error, setError] = useState<string>();
    const [processing, setProcessing] = useState(false);

    const nodeIds = nodes.map((node) => node.id);
    const tagsOnSelection = [...new Set(nodes.flatMap((node) => node.tags))];
    const count = `${nodes.length} ${nodes.length === 1 ? 'device' : 'devices'}`;

    const closeDialog = () => {
        setDialog(null);
        setConfirmation('');
        setError(undefined);
    };

    const onSuccess = () => {
        closeDialog();
        onClear();
    };

    const onFinish = () => setProcessing(false);

    const changeTag = (action: 'add-tag' | 'remove-tag', tag: string) => {
        router.post(
            DeviceBulkController.updateTags().url,
            { action, tag, nodeIds },
            { onSuccess, onError: (errors) => setError(errors.tag) },
        );
    };

    const logOut = () => {
        setProcessing(true);
        router.post(
            DeviceBulkController.expire().url,
            { nodeIds },
            { onSuccess, onFinish },
        );
    };

    const destroy = () => {
        setProcessing(true);
        router.delete(DeviceBulkController.destroy().url, {
            data: { nodeIds, confirmation },
            onSuccess,
            onError: (errors) => setError(errors.confirmation),
            onFinish,
        });
    };

    return (
        <div className="flex flex-wrap items-center gap-2 rounded-lg border border-sidebar-border/70 bg-muted/40 px-3 py-2 text-sm dark:border-sidebar-border">
            <span className="font-medium">{count} selected</span>

            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button variant="outline" size="sm">
                        Add tag
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start">
                    {tagCatalog?.tags.length ? (
                        tagCatalog.tags.map((tag) => (
                            <DropdownMenuItem
                                key={tag}
                                onSelect={() => changeTag('add-tag', tag)}
                            >
                                {tag}
                            </DropdownMenuItem>
                        ))
                    ) : (
                        <DropdownMenuLabel className="max-w-64 font-normal text-muted-foreground">
                            No tags are declared. A tag has to be in the{' '}
                            <Link
                                href={PolicyController.index()}
                                className="underline"
                            >
                                policy&apos;s tagOwners
                            </Link>{' '}
                            before devices can use it.
                        </DropdownMenuLabel>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>

            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={tagsOnSelection.length === 0}
                    >
                        Remove tag
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start">
                    {tagsOnSelection.map((tag) => (
                        <DropdownMenuItem
                            key={tag}
                            onSelect={() => changeTag('remove-tag', tag)}
                        >
                            {tag}
                        </DropdownMenuItem>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>

            <Button
                variant="outline"
                size="sm"
                onClick={() => setDialog('expire')}
            >
                Log out
            </Button>
            <Button
                variant="destructive"
                size="sm"
                onClick={() => setDialog('delete')}
            >
                Delete
            </Button>
            <Button variant="ghost" size="sm" onClick={onClear}>
                Clear
            </Button>

            <InputError message={dialog ? undefined : error} />

            <Dialog
                open={dialog !== null}
                onOpenChange={(open) => !open && closeDialog()}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {dialog === 'expire'
                                ? `Log out ${count}?`
                                : `Delete ${count}?`}
                        </DialogTitle>
                        <DialogDescription>
                            {dialog === 'expire'
                                ? 'Each device will have to log in again before it can reconnect.'
                                : 'This removes each device from headscale. It cannot be undone, and they would have to register again.'}{' '}
                            If you have not confirmed your password recently,
                            you will be asked to, and then to repeat this
                            action.
                        </DialogDescription>
                    </DialogHeader>

                    <ul className="max-h-40 overflow-y-auto text-sm text-muted-foreground">
                        {nodes.map((node) => (
                            <li key={node.id}>{node.givenName || node.name}</li>
                        ))}
                    </ul>

                    {dialog === 'delete' && (
                        <div className="grid gap-2">
                            <label
                                htmlFor="bulk-delete-confirmation"
                                className="text-sm"
                            >
                                Type <strong>delete</strong> to confirm
                            </label>
                            <Input
                                id="bulk-delete-confirmation"
                                value={confirmation}
                                autoComplete="off"
                                onChange={(event) =>
                                    setConfirmation(event.target.value)
                                }
                            />
                            <InputError message={error} />
                        </div>
                    )}

                    <DialogFooter>
                        <Button variant="ghost" onClick={closeDialog}>
                            Cancel
                        </Button>
                        {dialog === 'expire' ? (
                            <Button disabled={processing} onClick={logOut}>
                                Log out
                            </Button>
                        ) : (
                            <Button
                                variant="destructive"
                                disabled={
                                    processing || confirmation !== 'delete'
                                }
                                onClick={destroy}
                            >
                                Delete
                            </Button>
                        )}
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
