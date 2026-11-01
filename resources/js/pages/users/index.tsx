import { Head, Link, usePage, usePoll } from '@inertiajs/react';
import UserController from '@/actions/App/Http/Controllers/UserController';
import { RelativeTime } from '@/components/devices/device-time';
import { DeviceOwner } from '@/components/devices/device-owner';
import { Badge } from '@/components/ui/badge';
import { Skeleton } from '@/components/ui/skeleton';
import {
    CreateUserDialog,
    DeleteUserDialog,
    RenameUserDialog,
} from '@/components/users/user-dialogs';

type Props = {
    users?: App.Data.Headscale.UserSummaryData[];
};

export default function UsersIndex({ users }: Props) {
    const page = usePage();
    const lastUpdateFailed = page.rescuedProps?.includes('users') ?? false;

    usePoll(
        page.props.headscale?.pollMs ?? 8000,
        { only: ['users'] },
        { background: 'pause' },
    );

    return (
        <>
            <Head title="Users" />
            <div className="flex flex-col gap-4 p-4">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-lg font-semibold">Users</h1>
                    <CreateUserDialog />
                </div>

                {users ? (
                    <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-sidebar-border/70 text-muted-foreground dark:border-sidebar-border">
                                <tr>
                                    {[
                                        'Name',
                                        'Display name',
                                        'Email',
                                        'Provider',
                                        'Devices',
                                        'Created',
                                    ].map((heading) => (
                                        <th
                                            key={heading}
                                            scope="col"
                                            className="px-3 py-2 font-medium"
                                        >
                                            {heading}
                                        </th>
                                    ))}
                                    <th scope="col" className="px-3 py-2">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {users.map(
                                    ({
                                        user,
                                        deviceCount,
                                        preAuthKeyCount,
                                    }) => (
                                        <tr
                                            key={user.id}
                                            className="border-b border-sidebar-border/70 last:border-0 dark:border-sidebar-border"
                                        >
                                            <td className="px-3 py-2">
                                                <Link
                                                    href={
                                                        UserController.show(
                                                            user.id,
                                                        ).url
                                                    }
                                                    className="font-medium hover:underline"
                                                >
                                                    <DeviceOwner
                                                        user={{
                                                            ...user,
                                                            displayName: '',
                                                        }}
                                                    />
                                                </Link>
                                            </td>
                                            <td className="px-3 py-2">
                                                {user.displayName || '—'}
                                            </td>
                                            <td className="px-3 py-2">
                                                {user.email || '—'}
                                            </td>
                                            <td className="px-3 py-2">
                                                {user.provider ? (
                                                    <Badge variant="secondary">
                                                        {user.provider.toUpperCase()}
                                                    </Badge>
                                                ) : (
                                                    'Local'
                                                )}
                                            </td>
                                            <td className="px-3 py-2">
                                                {deviceCount}
                                            </td>
                                            <td className="px-3 py-2 whitespace-nowrap">
                                                {user.createdAt ? (
                                                    <RelativeTime
                                                        timestamp={
                                                            user.createdAt
                                                        }
                                                    />
                                                ) : (
                                                    '—'
                                                )}
                                            </td>
                                            <td className="px-3 py-2">
                                                <span className="flex justify-end gap-2">
                                                    <RenameUserDialog
                                                        key={user.name}
                                                        user={user}
                                                    />
                                                    <DeleteUserDialog
                                                        user={user}
                                                        deviceCount={
                                                            deviceCount
                                                        }
                                                        preAuthKeyCount={
                                                            preAuthKeyCount
                                                        }
                                                    />
                                                </span>
                                            </td>
                                        </tr>
                                    ),
                                )}
                            </tbody>
                        </table>

                        {users.length === 0 && (
                            <p className="p-6 text-center text-sm text-muted-foreground">
                                No users yet. Create one to start registering
                                devices.
                            </p>
                        )}
                    </div>
                ) : lastUpdateFailed ? (
                    <p className="text-sm text-destructive">
                        Could not load users from headscale. The status at the
                        top of the page has the reason.
                    </p>
                ) : (
                    <div className="space-y-2">
                        <Skeleton className="h-10 w-full" />
                        <Skeleton className="h-10 w-full" />
                    </div>
                )}
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Users', href: UserController.index() }],
};
