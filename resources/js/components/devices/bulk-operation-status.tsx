import { router } from '@inertiajs/react';
import { X } from 'lucide-react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

export function BulkOperationStatus({
    operation,
}: {
    operation: App.Data.Headscale.BulkOperationData;
}) {
    const failures = operation.results.filter((result) => !result.succeeded);
    const succeeded = operation.results.length - failures.length;

    const dismiss = () => {
        router.visit(DeviceController.index().url, { preserveState: true });
    };

    if (operation.status === 'queued') {
        return (
            <Alert>
                <Spinner />
                <AlertTitle>
                    {operation.label}: working on {operation.total}{' '}
                    {operation.total === 1 ? 'device' : 'devices'}
                </AlertTitle>
                <AlertDescription>
                    This runs in the queue. If it stays here, check that a queue
                    worker is running.
                </AlertDescription>
            </Alert>
        );
    }

    return (
        <Alert
            variant={
                operation.status === 'failed' || failures.length > 0
                    ? 'destructive'
                    : 'default'
            }
            className="relative"
        >
            <AlertTitle>
                {operation.status === 'failed'
                    ? `${operation.label} could not finish`
                    : `${operation.label}: ${succeeded} of ${operation.total} succeeded`}
            </AlertTitle>
            {(operation.failureMessage || failures.length > 0) && (
                <AlertDescription>
                    {operation.failureMessage}
                    {failures.length > 0 && (
                        <ul>
                            {failures.map((failure) => (
                                <li key={failure.nodeId}>
                                    {failure.nodeName}: {failure.message}
                                </li>
                            ))}
                        </ul>
                    )}
                </AlertDescription>
            )}
            <Button
                variant="ghost"
                size="icon"
                aria-label="Dismiss"
                className="absolute top-2 right-2 size-6"
                onClick={dismiss}
            >
                <X className="size-4" />
            </Button>
        </Alert>
    );
}
