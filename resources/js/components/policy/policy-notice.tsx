import { ExternalLink, FileText, ShieldAlert } from 'lucide-react';
import type { ReactNode } from 'react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

const DOCS_URL = 'https://headscale.net/stable/ref/policy/';

type Props = {
    status: App.Enums.PolicyStatus;
    canRestore: boolean;
    onStart: () => void;
    onRestore: () => void;
};

function DocsLink() {
    return (
        <a
            href={DOCS_URL}
            target="_blank"
            rel="noreferrer"
            className="inline-flex items-center gap-1 underline underline-offset-4"
        >
            Read the headscale policy docs
            <ExternalLink className="size-3" />
        </a>
    );
}

function Code({ children }: { children: ReactNode }) {
    return (
        <code className="rounded bg-muted px-1 py-0.5 font-mono text-xs">
            {children}
        </code>
    );
}

export function PolicyNotice({
    status,
    canRestore,
    onStart,
    onRestore,
}: Props) {
    if (status === 'stored') {
        return null;
    }

    if (status === 'file-backed') {
        return (
            <Alert>
                <FileText />
                <AlertTitle>This policy is read-only here</AlertTitle>
                <AlertDescription>
                    <p>
                        Headscale reads it from a file, so it can only be
                        changed on the server. To edit it here, set{' '}
                        <Code>policy.mode: database</Code> in headscale&apos;s{' '}
                        <Code>config.yaml</Code>, restart headscale, then load
                        the file once with{' '}
                        <Code>headscale policy set -f your-policy.hujson</Code>.
                    </p>
                    <DocsLink />
                </AlertDescription>
            </Alert>
        );
    }

    if (status === 'file-missing') {
        return (
            <Alert>
                <ShieldAlert />
                <AlertTitle>No policy set</AlertTitle>
                <AlertDescription>
                    <p>
                        Headscale is looking for a policy file and doesn&apos;t
                        have one, so every device can reach every other device
                        and no tags can be used. To add a policy:
                    </p>
                    <ol className="list-decimal space-y-1 pl-5">
                        <li>
                            Set <Code>policy.mode: database</Code> in
                            headscale&apos;s <Code>config.yaml</Code>.
                        </li>
                        <li>Restart headscale.</li>
                        <li>Come back here and write your policy.</li>
                    </ol>
                    <p>
                        To keep it in a file instead, point{' '}
                        <Code>policy.path</Code> at the file and restart.
                    </p>
                    <DocsLink />
                </AlertDescription>
            </Alert>
        );
    }

    return (
        <Alert>
            <ShieldAlert />
            <AlertTitle>No policy set</AlertTitle>
            <AlertDescription>
                <p>
                    Until a policy exists, every device can reach every other
                    device and no tags can be used. The starter policy keeps
                    that behaviour, so saving it changes nothing until you add
                    your own rules.
                </p>
                <DocsLink />
                <div className="mt-2 flex flex-wrap gap-2">
                    <Button size="sm" onClick={onStart}>
                        Start from the starter policy
                    </Button>
                    {canRestore && (
                        <Button size="sm" variant="outline" onClick={onRestore}>
                            Restore the latest saved version
                        </Button>
                    )}
                </div>
            </AlertDescription>
        </Alert>
    );
}
