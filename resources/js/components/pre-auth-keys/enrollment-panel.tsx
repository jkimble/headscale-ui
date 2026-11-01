import { CopyValue } from '@/components/copy-value';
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

type Props = {
    enrollment: App.Data.Headscale.EnrollmentData | null;
    onClose: () => void;
};

function platformNotes({ loginServer }: App.Data.Headscale.EnrollmentData) {
    return [
        {
            platform: 'Linux, macOS and Windows',
            note: 'Run the command in a terminal. Linux usually needs sudo, and Windows needs an administrator shell.',
        },
        {
            platform: 'Android',
            note: `In the app, open Settings, Accounts, then the three-dot menu, and choose Use an alternate server. Enter ${loginServer} and close any login prompt. Go back to the same menu, choose Use an auth key, and paste the key.`,
        },
        {
            platform: 'iOS',
            note: `Headscale's guide has no auth key step on iOS. Tap the account icon, Log in, then the options menu, choose Use custom coordination server, and enter ${loginServer}.`,
        },
    ];
}

export function EnrollmentPanel({ enrollment, onClose }: Props) {
    return (
        <Dialog
            open={enrollment !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent
                className="max-h-[90svh] overflow-y-auto sm:max-w-2xl"
                onEscapeKeyDown={(event) => event.preventDefault()}
                onInteractOutside={(event) => event.preventDefault()}
            >
                {enrollment && (
                    <>
                        <DialogHeader>
                            <DialogTitle>Your new key</DialogTitle>
                            <DialogDescription>
                                Use it to enroll a device.
                            </DialogDescription>
                        </DialogHeader>

                        <Alert>
                            <AlertTitle>
                                This is the only time you will see it
                            </AlertTitle>
                            <AlertDescription>
                                Headscale stores only a hash, so the full key
                                cannot be shown again. Copy it now if you need
                                it later.
                            </AlertDescription>
                        </Alert>

                        <div className="grid gap-1">
                            <span className="text-sm font-medium">Key</span>
                            <CopyValue
                                value={enrollment.key}
                                className="text-left break-all"
                            />
                        </div>

                        <div className="grid gap-1">
                            <span className="text-sm font-medium">Command</span>
                            <CopyValue
                                value={enrollment.command}
                                className="text-left break-all"
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-[auto_1fr]">
                            <div className="grid justify-items-center gap-1">
                                <div
                                    className="size-48 rounded-lg bg-white p-2 [&>svg]:size-full"
                                    role="img"
                                    aria-label="QR code of the enrollment command"
                                    dangerouslySetInnerHTML={{
                                        __html: enrollment.qrCodeSvg,
                                    }}
                                />
                                <span className="text-xs text-muted-foreground">
                                    Scan to get the command on another device.
                                </span>
                            </div>

                            <dl className="grid content-start gap-2 text-sm">
                                {platformNotes(enrollment).map(
                                    ({ platform, note }) => (
                                        <div key={platform}>
                                            <dt className="font-medium">
                                                {platform}
                                            </dt>
                                            <dd className="text-muted-foreground">
                                                {note}
                                            </dd>
                                        </div>
                                    ),
                                )}
                            </dl>
                        </div>

                        <DialogFooter>
                            <Button onClick={onClose}>I've saved it</Button>
                        </DialogFooter>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}
