import { useForm } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import PolicyController from '@/actions/App/Http/Controllers/PolicyController';
import InputError from '@/components/input-error';
import { PolicyDiff } from '@/components/policy/policy-diff';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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

type Props = {
    policy: App.Data.Headscale.PolicySnapshotData;
    body: string;
    note: string;
    serverMoved: boolean;
    warnings: string[];
    onNoteChange: (note: string) => void;
    onClose: () => void;
};

export function SavePolicyDialog({
    policy,
    body,
    note,
    serverMoved,
    warnings,
    onNoteChange,
    onClose,
}: Props) {
    const form = useForm<{ note: string }>({ note });
    const errors = form.errors as Record<string, string | undefined>;

    const save = () => {
        form.transform((data) => ({
            ...data,
            body,
            baseUpdatedAt: policy.updatedAt,
        }));

        form.put(PolicyController.update.url(), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: onClose,
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>Review and save</DialogTitle>
                    <DialogDescription>
                        Headscale accepted this draft. Saving applies it to
                        every device straight away.
                    </DialogDescription>
                </DialogHeader>

                {serverMoved && (
                    <Alert>
                        <TriangleAlert />
                        <AlertTitle>
                            The policy changed while you were editing
                        </AlertTitle>
                        <AlertDescription>
                            These changes are compared with the newest version.
                            Saving replaces it.
                        </AlertDescription>
                    </Alert>
                )}

                {warnings.length > 0 && (
                    <Alert>
                        <TriangleAlert />
                        <AlertTitle>Check these before saving</AlertTitle>
                        <AlertDescription>
                            <ul className="list-disc pl-4">
                                {warnings.map((warning) => (
                                    <li key={warning}>{warning}</li>
                                ))}
                            </ul>
                        </AlertDescription>
                    </Alert>
                )}

                <PolicyDiff original={policy.body} modified={body} />

                <div className="grid gap-2">
                    <Label htmlFor="policy-note">Note (optional)</Label>
                    <Input
                        id="policy-note"
                        maxLength={255}
                        value={form.data.note}
                        placeholder="What changed and why"
                        onChange={(event) => {
                            form.setData('note', event.target.value);
                            onNoteChange(event.target.value);
                        }}
                    />
                    <InputError message={errors.note} />
                </div>

                <InputError message={errors.body ?? errors.baseUpdatedAt} />

                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        Cancel
                    </Button>
                    <Button onClick={save} disabled={form.processing}>
                        Save policy
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
