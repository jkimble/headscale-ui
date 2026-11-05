import { Head, Link, setLayoutProps, usePage } from '@inertiajs/react';
import { useBackgroundPoll } from '@/hooks/use-background-poll';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import UserController from '@/actions/App/Http/Controllers/UserController';
import { OnlineDot } from '@/components/devices/device-badges';
import { DeviceOwner } from '@/components/devices/device-owner';
import { DeviceLastSeen } from '@/components/devices/device-time';
import { PreAuthKeysTable } from '@/components/pre-auth-keys/pre-auth-keys-table';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    DeleteUserDialog,
    RenameUserDialog,
} from '@/components/users/user-dialogs';
import { deviceName } from '@/lib/devices';

type Props = {
    user: App.Data.Headscale.UserData;
    devices: App.Data.Headscale.NodeData[];
    preAuthKeys: App.Data.Headscale.PreAuthKeyData[];
};

export default function UsersShow({ user, devices, preAuthKeys }: Props) {
    const { headscale } = usePage().props;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Users', href: UserController.index() },
            { title: user.name, href: UserController.show(user.id) },
        ],
    });

    useBackgroundPoll(headscale?.pollMs ?? 8000, {
        only: ['user', 'devices', 'preAuthKeys'],
    });

    return (
        <>
            <Head title={user.name} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="grid gap-1">
                        <span className="flex items-center gap-2 text-xl font-semibold">
                            <DeviceOwner user={user} />
                            {user.provider && (
                                <Badge variant="secondary">
                                    {user.provider.toUpperCase()}
                                </Badge>
                            )}
                        </span>
                        {user.email && (
                            <p className="text-sm text-muted-foreground">
                                {user.email}
                            </p>
                        )}
                        {user.provider && (
                            <p className="text-sm text-muted-foreground">
                                This user comes from your identity provider, so
                                headscale will not rename them.
                            </p>
                        )}
                    </div>
                    <span className="flex gap-2">
                        <RenameUserDialog key={user.name} user={user} />
                        <DeleteUserDialog
                            user={user}
                            deviceCount={devices.length}
                            preAuthKeyCount={preAuthKeys.length}
                        />
                    </span>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Devices ({devices.length})</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {devices.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                This user has no devices.
                            </p>
                        ) : (
                            <ul className="grid gap-2 text-sm">
                                {devices.map((device) => (
                                    <li
                                        key={device.id}
                                        className="flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <Link
                                            href={
                                                DeviceController.show(device.id)
                                                    .url
                                            }
                                            className="font-medium hover:underline"
                                        >
                                            {deviceName(device)}
                                        </Link>
                                        <span className="flex items-center gap-4 text-muted-foreground">
                                            <span className="font-mono text-xs">
                                                {device.ipv4}
                                            </span>
                                            <OnlineDot online={device.online} />
                                            <DeviceLastSeen node={device} />
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            Pre-auth keys ({preAuthKeys.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <PreAuthKeysTable keys={preAuthKeys} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
