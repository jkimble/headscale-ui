import { useHttp } from '@inertiajs/react';
import { CircleCheck, CircleX, TriangleAlert } from 'lucide-react';
import { useEffect, useState } from 'react';
import PolicyController from '@/actions/App/Http/Controllers/PolicyController';
import { PolicyEditor } from '@/components/policy/policy-editor';
import { PolicyHistory } from '@/components/policy/policy-history';
import { PolicyNotice } from '@/components/policy/policy-notice';
import { PolicyOverview } from '@/components/policy/policy-overview';
import { SavePolicyDialog } from '@/components/policy/save-policy-dialog';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useNow } from '@/hooks/use-now';
import { clearDraft, readDraft, writeDraft } from '@/lib/policy-draft';
import type { PolicyDraft } from '@/lib/policy-draft';
import { formatAbsolute, formatRelative } from '@/lib/time';

type Props = {
    policy: App.Data.Headscale.PolicySnapshotData;
    analysis: App.Data.Headscale.PolicyAnalysisData | null;
    versions: App.Data.PolicyVersionData[];
};

type CheckedDraft = {
    body: string;
    result: App.Data.Headscale.PolicyCheckData;
};

const STARTER_POLICY = `{
  // Every device can reach every other device, as it can with no policy.
  // Add groups, tagOwners and narrower grants, then remove this rule.
  "grants": [
    {"src": ["*"], "dst": ["*"], "ip": ["*"]},
  ],
}
`;

const DEFAULT_POLICY = `{
  // Headscale's default. With no acls or grants, every device can reach every other device.
}
`;

export function PolicyWorkspace({ policy, analysis, versions }: Props) {
    const now = useNow();
    const [tab, setTab] = useState('editor');
    const [draft, setDraft] = useState<PolicyDraft | null>(readDraft);
    const [isReviewing, setIsReviewing] = useState(false);
    const [checked, setChecked] = useState<CheckedDraft | null>(null);
    const http = useHttp<{ body: string }, App.Data.Headscale.PolicyCheckData>({
        body: '',
    });

    const isDirty =
        policy.isEditable && draft !== null && draft.body !== policy.body;
    const value = isDirty ? draft.body : policy.body;
    const serverMoved = isDirty && draft.baseUpdatedAt !== policy.updatedAt;
    const hasEditor =
        policy.status === 'file-backed' ||
        policy.status === 'stored' ||
        (policy.status === 'not-set' && isDirty);
    const check = checked?.body === value ? checked.result : null;
    const problem =
        check?.line && check.message
            ? {
                  line: check.line,
                  column: check.column,
                  message: check.message,
              }
            : null;

    useEffect(() => {
        if (isDirty) {
            writeDraft(draft);
        } else {
            clearDraft();
        }
    }, [isDirty, draft]);

    const edit = (body: string) => {
        setDraft({
            body,
            note: isDirty ? draft.note : '',
            baseUpdatedAt: isDirty ? draft.baseUpdatedAt : policy.updatedAt,
        });
    };

    const startFrom = (body: string, note: string) => {
        setDraft({ body, note, baseUpdatedAt: policy.updatedAt });
        setTab('editor');
    };

    const restore = (version: App.Data.PolicyVersionData) => {
        startFrom(
            version.body,
            `Restored from ${formatAbsolute(version.createdAt)}`,
        );
    };

    const runCheck = async () => {
        http.transform(() => ({ body: value }));

        try {
            const result = await http.post(PolicyController.check.url());

            setChecked({ body: value, result });

            return result;
        } catch {
            setChecked({
                body: value,
                result: {
                    valid: false,
                    message: 'Could not check the policy. Try again.',
                    line: null,
                    column: null,
                    warnings: [],
                },
            });

            return null;
        }
    };

    const review = async () => {
        const result = await runCheck();

        if (result?.valid) {
            setIsReviewing(true);
        }
    };

    return (
        <div className="flex flex-col gap-4">
            <div>
                <h1 className="text-2xl font-semibold">Policy</h1>
                <p className="text-sm text-muted-foreground">
                    {policy.updatedAt && policy.status === 'stored' ? (
                        <span title={formatAbsolute(policy.updatedAt)}>
                            Saved {formatRelative(policy.updatedAt, now)}
                        </span>
                    ) : (
                        'Controls which devices can reach each other.'
                    )}
                </p>
            </div>

            <Tabs value={tab} onValueChange={setTab}>
                <TabsList>
                    <TabsTrigger value="editor">Editor</TabsTrigger>
                    <TabsTrigger value="access">Access</TabsTrigger>
                    <TabsTrigger value="history">History</TabsTrigger>
                </TabsList>

                <TabsContent value="editor" className="grid grid-cols-1 gap-3">
                    <PolicyNotice
                        status={policy.status}
                        canRestore={versions.length > 0}
                        onStart={() =>
                            startFrom(STARTER_POLICY, 'First policy')
                        }
                        onRestore={() => restore(versions[0])}
                    />

                    {hasEditor && (
                        <>
                            {policy.isEditable && (
                                <div className="flex flex-wrap items-center gap-2">
                                    <Button
                                        variant="outline"
                                        onClick={runCheck}
                                        disabled={http.processing}
                                    >
                                        Validate
                                    </Button>
                                    <Button
                                        onClick={review}
                                        disabled={!isDirty || http.processing}
                                    >
                                        Review and save
                                    </Button>
                                    <Button
                                        variant="outline"
                                        onClick={() =>
                                            startFrom(
                                                DEFAULT_POLICY,
                                                'Back to the default policy',
                                            )
                                        }
                                        disabled={
                                            isDirty ||
                                            policy.body === DEFAULT_POLICY
                                        }
                                        title={
                                            isDirty
                                                ? 'Save or discard your changes first'
                                                : undefined
                                        }
                                    >
                                        Set default policy
                                    </Button>
                                    {isDirty && (
                                        <>
                                            <Button
                                                variant="ghost"
                                                onClick={() => setDraft(null)}
                                            >
                                                Discard changes
                                            </Button>
                                            <span className="text-sm text-muted-foreground">
                                                Unsaved changes
                                            </span>
                                        </>
                                    )}
                                </div>
                            )}

                            {isDirty && value === DEFAULT_POLICY && (
                                <Alert>
                                    <TriangleAlert />
                                    <AlertTitle>
                                        This hasn&apos;t been saved yet
                                    </AlertTitle>
                                    <AlertDescription>
                                        Saving removes your rules, tag owners
                                        and Tailscale SSH rules, and lets every
                                        device reach every other device.
                                    </AlertDescription>
                                </Alert>
                            )}

                            {serverMoved && (
                                <Alert>
                                    <TriangleAlert />
                                    <AlertTitle>
                                        The policy changed while you were
                                        editing
                                    </AlertTitle>
                                    <AlertDescription>
                                        Your draft started from an older
                                        version. Review the changes before
                                        saving over the newest one.
                                    </AlertDescription>
                                </Alert>
                            )}

                            {check && !check.valid && (
                                <Alert variant="destructive">
                                    <CircleX />
                                    <AlertTitle>
                                        Headscale refused this policy
                                    </AlertTitle>
                                    <AlertDescription>
                                        {check.message}
                                    </AlertDescription>
                                </Alert>
                            )}

                            {check?.valid && (
                                <Alert>
                                    {check.warnings.length > 0 ? (
                                        <TriangleAlert />
                                    ) : (
                                        <CircleCheck />
                                    )}
                                    <AlertTitle>
                                        Headscale accepted this policy
                                    </AlertTitle>
                                    {check.warnings.length > 0 && (
                                        <AlertDescription>
                                            <ul className="list-disc pl-4">
                                                {check.warnings.map(
                                                    (warning) => (
                                                        <li key={warning}>
                                                            {warning}
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        </AlertDescription>
                                    )}
                                </Alert>
                            )}

                            <PolicyEditor
                                value={value}
                                readOnly={!policy.isEditable}
                                problem={problem}
                                onChange={edit}
                            />
                        </>
                    )}
                </TabsContent>

                <TabsContent value="access">
                    {analysis ? (
                        <PolicyOverview analysis={analysis} />
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            There is no saved policy to explain yet.
                        </p>
                    )}
                </TabsContent>

                <TabsContent value="history">
                    <PolicyHistory
                        policy={policy}
                        versions={versions}
                        onRestore={restore}
                    />
                </TabsContent>
            </Tabs>

            {isReviewing && isDirty && (
                <SavePolicyDialog
                    policy={policy}
                    body={value}
                    note={draft.note}
                    serverMoved={serverMoved}
                    warnings={check?.warnings ?? []}
                    onNoteChange={(note) => setDraft({ ...draft, note })}
                    onClose={() => setIsReviewing(false)}
                />
            )}
        </div>
    );
}
