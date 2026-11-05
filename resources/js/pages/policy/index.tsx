import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import PolicyController from '@/actions/App/Http/Controllers/PolicyController';
import { PolicyWorkspace } from '@/components/policy/policy-workspace';
import { Skeleton } from '@/components/ui/skeleton';

type Props = {
    policy?: App.Data.Headscale.PolicySnapshotData;
    analysis?: App.Data.Headscale.PolicyAnalysisData | null;
    versions: App.Data.PolicyVersionData[];
};

export default function PolicyIndex({ policy, analysis, versions }: Props) {
    const page = usePage();
    const lastUpdateFailed = page.rescuedProps?.includes('policy') ?? false;

    // Deferred props drop out while a save reloads them, and the open editor
    // and its dialog have to stay in place through that.
    const [loaded, setLoaded] = useState({ policy, analysis });

    if (policy && (policy !== loaded.policy || analysis !== loaded.analysis)) {
        setLoaded({ policy, analysis });
    }

    return (
        <>
            <Head title="Policy" />
            <div className="p-4">
                {loaded.policy ? (
                    <PolicyWorkspace
                        policy={loaded.policy}
                        analysis={loaded.analysis ?? null}
                        versions={versions}
                    />
                ) : lastUpdateFailed ? (
                    <p className="rounded-xl border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive">
                        Could not load the policy from headscale. The status at
                        the top of the page has the reason.
                    </p>
                ) : (
                    <div className="space-y-2">
                        <Skeleton className="h-10 w-48" />
                        <Skeleton className="h-96 w-full" />
                    </div>
                )}
            </div>
        </>
    );
}

PolicyIndex.layout = {
    breadcrumbs: [{ title: 'Policy', href: PolicyController.index() }],
};
