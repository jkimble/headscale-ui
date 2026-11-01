import { useState } from 'react';
import { CopyValue } from '@/components/copy-value';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

type Props = {
    secret: string;
    onClose: () => void;
};

export function ApiKeySecretPanel({ secret, onClose }: Props) {
    const [hasSaved, setHasSaved] = useState(false);

    return (
        <Dialog open onOpenChange={(open) => !open && hasSaved && onClose()}>
            <DialogContent
                className="sm:max-w-xl"
                onEscapeKeyDown={(event) => event.preventDefault()}
                onInteractOutside={(event) => event.preventDefault()}
            >
                <DialogHeader>
                    <DialogTitle>Your new API key</DialogTitle>
                    <DialogDescription>
                        It has full admin access to headscale.
                    </DialogDescription>
                </DialogHeader>

                <Alert>
                    <AlertTitle>
                        This is the only time you will see it
                    </AlertTitle>
                    <AlertDescription>
                        Headscale stores only a hash and this app doesn&apos;t
                        keep it, so the key can&apos;t be shown again.
                    </AlertDescription>
                </Alert>

                <CopyValue value={secret} className="text-left break-all" />

                <div className="flex items-center gap-2">
                    <Checkbox
                        id="api-key-saved"
                        checked={hasSaved}
                        onCheckedChange={(checked) =>
                            setHasSaved(checked === true)
                        }
                    />
                    <Label htmlFor="api-key-saved">I&apos;ve saved it</Label>
                </div>

                <DialogFooter>
                    <Button disabled={!hasSaved} onClick={onClose}>
                        Done
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
