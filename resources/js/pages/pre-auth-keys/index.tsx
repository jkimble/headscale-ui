import { Head, usePage } from '@inertiajs/react';
import { useBackgroundPoll } from '@/hooks/use-background-poll';
import { useState } from 'react';
import PreAuthKeyController from '@/actions/App/Http/Controllers/PreAuthKeyController';
import { CreateKeyDialog } from '@/components/pre-auth-keys/create-key-dialog';
import { EnrollmentPanel } from '@/components/pre-auth-keys/enrollment-panel';
import { PreAuthKeysTable } from '@/components/pre-auth-keys/pre-auth-keys-table';
import { Skeleton } from '@/components/ui/skeleton';

type Props = {
    preAuthKeys?: App.Data.Headscale.PreAuthKeyData[];
    users?: App.Data.Headscale.UserData[];
    tagCatalog?: App.Data.Headscale.TagCatalogData;
};

export default function PreAuthKeysIndex({
    preAuthKeys,
    users,
    tagCatalog,
}: Props) {
    const page = usePage();
    const [enrollment, setEnrollment] =
        useState<App.Data.Headscale.EnrollmentData | null>(null);

    const lastUpdateFailed =
        page.rescuedProps?.includes('preAuthKeys') ?? false;

    useBackgroundPoll(page.props.headscale?.pollMs ?? 8000, {
        only: ['preAuthKeys'],
    });

    return (
        <>
            <Head title="Pre-auth keys" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Pre-auth keys
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Headscale masks keys after creation, so only a key's
                            prefix is listed here.
                        </p>
                    </div>
                    <CreateKeyDialog
                        users={users}
                        tagCatalog={tagCatalog}
                        onCreated={setEnrollment}
                    />
                </div>

                {preAuthKeys ? (
                    <div className="rounded-xl border border-border/70 bg-card p-2 surface-raised">
                        <PreAuthKeysTable keys={preAuthKeys} />
                    </div>
                ) : lastUpdateFailed ? (
                    <p className="rounded-xl border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive">
                        Could not load pre-auth keys from headscale. The status
                        at the top of the page has the reason.
                    </p>
                ) : (
                    <div className="space-y-2">
                        <Skeleton className="h-10 w-full" />
                        <Skeleton className="h-10 w-full" />
                    </div>
                )}
            </div>

            <EnrollmentPanel
                enrollment={enrollment}
                onClose={() => setEnrollment(null)}
            />
        </>
    );
}

PreAuthKeysIndex.layout = {
    breadcrumbs: [
        { title: 'Pre-auth keys', href: PreAuthKeyController.index() },
    ],
};
