import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ApiKeyController from '@/actions/App/Http/Controllers/ApiKeyController';
import { ApiKeySecretPanel } from '@/components/api-keys/api-key-secret-panel';
import { ApiKeysTable } from '@/components/api-keys/api-keys-table';
import { CreateApiKeyDialog } from '@/components/api-keys/create-api-key-dialog';
import { Skeleton } from '@/components/ui/skeleton';
import { TooltipProvider } from '@/components/ui/tooltip';

type Props = {
    apiKeys?: App.Data.Headscale.ApiKeyData[];
    inUsePrefix: string | null;
};

export default function ApiKeysIndex({ apiKeys, inUsePrefix }: Props) {
    const page = usePage();
    const [secret, setSecret] = useState<string | null>(null);

    const lastUpdateFailed = page.rescuedProps?.includes('apiKeys') ?? false;

    return (
        <>
            <Head title="API keys" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold">API keys</h1>
                        <p className="text-sm text-muted-foreground">
                            Each key has full admin access to headscale.
                        </p>
                    </div>
                    <CreateApiKeyDialog onCreated={setSecret} />
                </div>

                {apiKeys ? (
                    <div className="rounded-xl border border-border/70 bg-card p-2 surface-raised">
                        <TooltipProvider>
                            <ApiKeysTable
                                keys={apiKeys}
                                inUsePrefix={inUsePrefix}
                            />
                        </TooltipProvider>
                    </div>
                ) : lastUpdateFailed ? (
                    <p className="rounded-xl border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive">
                        Could not load API keys from headscale. The status at
                        the top of the page has the reason.
                    </p>
                ) : (
                    <div className="space-y-2">
                        <Skeleton className="h-10 w-full" />
                        <Skeleton className="h-10 w-full" />
                    </div>
                )}
            </div>

            {secret && (
                <ApiKeySecretPanel
                    secret={secret}
                    onClose={() => setSecret(null)}
                />
            )}
        </>
    );
}

ApiKeysIndex.layout = {
    breadcrumbs: [{ title: 'API keys', href: ApiKeyController.index() }],
};
