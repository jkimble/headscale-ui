import { Head, setLayoutProps, usePage } from '@inertiajs/react';
import { useBackgroundPoll } from '@/hooks/use-background-poll';
import type { ReactNode } from 'react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import { CopyValue } from '@/components/copy-value';
import { CliEquivalent } from '@/components/devices/cli-equivalent';
import { DeleteDevice } from '@/components/devices/delete-device';
import {
    OnlineDot,
    RegisterMethodBadge,
    RoleBadges,
    TagChips,
} from '@/components/devices/device-badges';
import { DeviceOwner } from '@/components/devices/device-owner';
import {
    DeviceExpiry,
    DeviceLastSeen,
    RelativeTime,
} from '@/components/devices/device-time';
import { ExpiryControls } from '@/components/devices/expiry-controls';
import { KeyField } from '@/components/devices/key-field';
import { RenameDevice } from '@/components/devices/rename-device';
import { RouteApproval } from '@/components/devices/route-approval';
import { TagEditor } from '@/components/devices/tag-editor';
import { PreAuthKeyValue } from '@/components/pre-auth-keys/pre-auth-key-value';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { deviceName, dnsName } from '@/lib/devices';

type Props = {
    node: App.Data.Headscale.NodeData;
    tagCatalog?: App.Data.Headscale.TagCatalogData;
};

function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid gap-0.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-sm">{children}</dd>
        </div>
    );
}

function PreAuthKeyDetails({
    preAuthKey,
}: {
    preAuthKey: App.Data.Headscale.PreAuthKeyData | null;
}) {
    if (!preAuthKey) {
        return (
            <p className="text-sm text-muted-foreground">
                This device was not registered with a pre-auth key.
            </p>
        );
    }

    return (
        <dl className="grid gap-3 sm:grid-cols-2">
            <Field label="Key">
                <PreAuthKeyValue preAuthKey={preAuthKey} />
            </Field>
            <Field label="Owner">{preAuthKey.user?.name ?? 'None'}</Field>
            <Field label="Reusable">{preAuthKey.reusable ? 'Yes' : 'No'}</Field>
            <Field label="Ephemeral">
                {preAuthKey.ephemeral ? 'Yes' : 'No'}
            </Field>
            <Field label="Used">{preAuthKey.used ? 'Yes' : 'No'}</Field>
            <Field label="ACL tags">
                {preAuthKey.aclTags.length > 0 ? (
                    <TagChips tags={preAuthKey.aclTags} />
                ) : (
                    'None'
                )}
            </Field>
            <Field label="Expires">
                {preAuthKey.expiration ? (
                    <RelativeTime timestamp={preAuthKey.expiration} />
                ) : (
                    'Never'
                )}
            </Field>
            <Field label="Created">
                {preAuthKey.createdAt ? (
                    <RelativeTime timestamp={preAuthKey.createdAt} />
                ) : (
                    'Unknown'
                )}
            </Field>
        </dl>
    );
}

export default function DevicesShow({ node, tagCatalog }: Props) {
    const { headscale } = usePage().props;
    const name = deviceName(node);
    const fullName = dnsName(node, headscale?.baseDomain ?? null);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Devices', href: DeviceController.index() },
            { title: name, href: DeviceController.show(node.id) },
        ],
    });

    useBackgroundPoll(headscale?.pollMs ?? 8000, { only: ['node'] });

    return (
        <>
            <Head title={name} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="grid gap-1">
                        <RenameDevice key={name} nodeId={node.id} name={name} />
                        {fullName && <CopyValue value={fullName} />}
                    </div>
                    <div className="flex flex-wrap items-center gap-2 text-sm">
                        <OnlineDot online={node.online} />
                        <RoleBadges node={node} />
                    </div>
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Details</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <dl className="grid gap-3 sm:grid-cols-2">
                                <Field label="ID">{node.id}</Field>
                                <Field label="Hostname">{node.name}</Field>
                                <Field label="Owner">
                                    <DeviceOwner user={node.user} />
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Headscale&apos;s API cannot move a
                                        device to another user.
                                    </p>
                                </Field>
                                <Field label="Registered with">
                                    <RegisterMethodBadge node={node} />
                                </Field>
                                <Field label="Addresses">
                                    <span className="grid justify-items-start gap-1">
                                        {node.ipAddresses.map((address) => (
                                            <CopyValue
                                                key={address}
                                                value={address}
                                            />
                                        ))}
                                    </span>
                                </Field>
                                <Field label="Last seen">
                                    <DeviceLastSeen node={node} />
                                </Field>
                                <Field label="Expires">
                                    <DeviceExpiry node={node} />
                                </Field>
                                <Field label="Created">
                                    {node.createdAt ? (
                                        <RelativeTime
                                            timestamp={node.createdAt}
                                        />
                                    ) : (
                                        'Unknown'
                                    )}
                                </Field>
                                <Field label="Machine key">
                                    <KeyField value={node.machineKey} />
                                </Field>
                                <Field label="Node key">
                                    <KeyField value={node.nodeKey} />
                                </Field>
                                <Field label="Disco key">
                                    <KeyField value={node.discoKey} />
                                </Field>
                            </dl>
                        </CardContent>
                    </Card>

                    <div className="grid content-start gap-4">
                        <Card>
                            <CardHeader>
                                <CardTitle>Tags</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <TagEditor
                                    key={node.tags.join()}
                                    node={node}
                                    tagCatalog={tagCatalog}
                                />
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Routes</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <RouteApproval
                                    key={[
                                        ...node.availableRoutes,
                                        ...node.approvedRoutes,
                                    ].join()}
                                    node={node}
                                />
                            </CardContent>
                        </Card>
                    </div>

                    <Card>
                        <CardHeader>
                            <CardTitle>Expiry</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ExpiryControls node={node} />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Pre-auth key</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <PreAuthKeyDetails preAuthKey={node.preAuthKey} />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>CLI equivalent</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CliEquivalent node={node} />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Danger zone</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <DeleteDevice nodeId={node.id} name={name} />
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
