import { EmptyState } from '@/components/empty-state';
import { Users } from 'lucide-react';
import { Head, Link, usePage } from '@inertiajs/react';
import { useBackgroundPoll } from '@/hooks/use-background-poll';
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

    useBackgroundPoll(page.props.headscale?.pollMs ?? 8000, {
        only: ['users'],
    });

    return (
        <>
            <Head title="Users" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold">Users</h1>
                    <CreateUserDialog />
                </div>

                {users ? (
                    <div className="overflow-x-auto rounded-xl border border-border/70 bg-card surface-raised">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border/70 bg-muted/40 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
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
                                            className="border-b border-border/60 transition-colors last:border-0 hover:bg-accent/40"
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
                            <div className="p-4">
                                <EmptyState
                                    icon={Users}
                                    title="No users yet"
                                    description="Create one to start registering devices."
                                />
                            </div>
                        )}
                    </div>
                ) : lastUpdateFailed ? (
                    <p className="rounded-xl border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive">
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
