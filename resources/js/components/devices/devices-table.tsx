import RegisterDeviceController from '@/actions/App/Http/Controllers/RegisterDeviceController';
import { EmptyState } from '@/components/empty-state';
import { Monitor, SearchX } from 'lucide-react';
import { Link, usePage } from '@inertiajs/react';
import type {
    ColumnVisibilityState,
    RowSelectionState,
    SortingState,
} from '@tanstack/react-table';
import {
    columnFilteringFeature,
    columnVisibilityFeature,
    createColumnHelper,
    createFilteredRowModel,
    createSortedRowModel,
    globalFilteringFeature,
    rowSelectionFeature,
    rowSortingFeature,
    sortFn_alphanumeric,
    sortFn_basic,
    tableFeatures,
    useTable,
} from '@tanstack/react-table';
import { ArrowDown, ArrowUp, Columns3 } from 'lucide-react';
import { useMemo, useState } from 'react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import { CopyValue } from '@/components/copy-value';
import { BulkActionsBar } from '@/components/devices/bulk-actions-bar';
import {
    OnlineDot,
    RegisterMethodBadge,
    RoleBadges,
    TagChips,
} from '@/components/devices/device-badges';
import { DeviceOwner } from '@/components/devices/device-owner';
import { DeviceExpiry, DeviceLastSeen } from '@/components/devices/device-time';
import { FilterMenu } from '@/components/devices/filter-menu';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import type { DeviceRole } from '@/lib/devices';
import {
    deviceName,
    deviceRoles,
    deviceStatuses,
    dnsName,
    searchableText,
} from '@/lib/devices';
import { fuzzyMatches } from '@/lib/fuzzy';

type Node = App.Data.Headscale.NodeData;

type Props = {
    nodes: Node[];
    tagCatalog?: App.Data.Headscale.TagCatalogData;
};

const statusOptions = [
    { value: 'online', label: 'Online' },
    { value: 'offline', label: 'Offline' },
    { value: 'expiring', label: 'Expiring soon' },
    { value: 'stale', label: 'Not seen in 30 days' },
];

const roleOptions: { value: DeviceRole; label: string }[] = [
    { value: 'exit', label: 'Exit node' },
    { value: 'subnet', label: 'Subnet router' },
    { value: 'none', label: 'No role' },
];

const emptyCell = <span className="text-muted-foreground">—</span>;

const features = tableFeatures({
    columnFilteringFeature,
    columnVisibilityFeature,
    globalFilteringFeature,
    rowSelectionFeature,
    rowSortingFeature,
    filteredRowModel: createFilteredRowModel(),
    sortedRowModel: createSortedRowModel(),
    filterFns: {},
    sortFns: { alphanumeric: sortFn_alphanumeric, basic: sortFn_basic },
});

const column = createColumnHelper<typeof features, Node>();

function buildColumns(baseDomain: string | null) {
    return column.columns([
        column.display({
            id: 'select',
            enableHiding: false,
            header: ({ table }) => {
                const visibleRows = table.getRowModel().rows;
                const selectedCount = visibleRows.filter((row) =>
                    row.getIsSelected(),
                ).length;

                return (
                    <Checkbox
                        aria-label="Select all shown devices"
                        checked={
                            selectedCount > 0 &&
                            (selectedCount === visibleRows.length ||
                                'indeterminate')
                        }
                        onCheckedChange={(checked) =>
                            table.setRowSelection(
                                checked === true
                                    ? Object.fromEntries(
                                          visibleRows.map((row) => [
                                              row.id,
                                              true,
                                          ]),
                                      )
                                    : {},
                            )
                        }
                    />
                );
            },
            cell: ({ row }) => (
                <Checkbox
                    aria-label={`Select ${deviceName(row.original)}`}
                    checked={row.getIsSelected()}
                    onCheckedChange={(checked) =>
                        row.toggleSelected(checked === true)
                    }
                />
            ),
        }),
        column.accessor(deviceName, {
            id: 'name',
            header: 'Name',
            sortFn: 'alphanumeric',
            enableHiding: false,
            cell: ({ row }) => {
                const node = row.original;
                const name = deviceName(node);
                const fullName = dnsName(node, baseDomain);

                return (
                    <div className="min-w-44">
                        <Link
                            href={DeviceController.show(node.id).url}
                            className="font-medium hover:underline"
                        >
                            {name}
                        </Link>
                        {node.name !== name && (
                            <div className="text-xs text-muted-foreground">
                                {node.name}
                            </div>
                        )}
                        {fullName && (
                            <div className="text-xs text-muted-foreground">
                                {fullName}
                            </div>
                        )}
                    </div>
                );
            },
        }),
        column.accessor((node) => node.user?.name ?? '', {
            id: 'owner',
            header: 'Owner',
            sortFn: 'alphanumeric',
            cell: ({ row }) => <DeviceOwner user={row.original.user} />,
        }),
        column.accessor((node) => node.ipv4 ?? '', {
            id: 'ipv4',
            header: 'IPv4',
            sortFn: 'alphanumeric',
            cell: ({ row }) =>
                row.original.ipv4 ? (
                    <CopyValue value={row.original.ipv4} />
                ) : (
                    emptyCell
                ),
        }),
        column.accessor((node) => node.ipv6 ?? '', {
            id: 'ipv6',
            header: 'IPv6',
            sortFn: 'alphanumeric',
            cell: ({ row }) =>
                row.original.ipv6 ? (
                    <CopyValue value={row.original.ipv6} />
                ) : (
                    emptyCell
                ),
        }),
        column.accessor((node) => (node.online ? 0 : 1), {
            id: 'status',
            header: 'Status',
            sortFn: 'basic',
            cell: ({ row }) => <OnlineDot online={row.original.online} />,
        }),
        column.accessor(
            (node) =>
                node.online
                    ? Number.MAX_SAFE_INTEGER
                    : new Date(node.lastSeen ?? 0).getTime(),
            {
                id: 'lastSeen',
                header: 'Last seen',
                sortFn: 'basic',
                cell: ({ row }) => <DeviceLastSeen node={row.original} />,
            },
        ),
        column.accessor(
            (node) =>
                node.expiry
                    ? new Date(node.expiry).getTime()
                    : Number.MAX_SAFE_INTEGER,
            {
                id: 'expiry',
                header: 'Expiry',
                sortFn: 'basic',
                cell: ({ row }) => <DeviceExpiry node={row.original} />,
            },
        ),
        column.accessor((node) => node.registerMethod, {
            id: 'method',
            header: 'Method',
            sortFn: 'alphanumeric',
            cell: ({ row }) => <RegisterMethodBadge node={row.original} />,
        }),
        column.accessor((node) => node.tags.join(' '), {
            id: 'tags',
            header: 'Tags',
            sortFn: 'alphanumeric',
            cell: ({ row }) => <TagChips tags={row.original.tags} />,
        }),
        column.accessor((node) => deviceRoles(node).join(' '), {
            id: 'role',
            header: 'Role',
            sortFn: 'alphanumeric',
            cell: ({ row }) => <RoleBadges node={row.original} />,
        }),
    ]);
}

function filterFromUrl(name: string): string[] {
    return new URLSearchParams(window.location.search).getAll(name);
}

function matchesAny(selected: string[], values: string[]): boolean {
    return (
        selected.length === 0 ||
        selected.some((value) => values.includes(value))
    );
}

export function DevicesTable({ nodes, tagCatalog }: Props) {
    'use no memo';

    const { headscale } = usePage().props;
    const baseDomain = headscale?.baseDomain ?? null;

    const [search, setSearch] = useState('');
    const [sorting, setSorting] = useState<SortingState>([]);
    const [rowSelection, setRowSelection] = useState<RowSelectionState>({});
    const [columnVisibility, setColumnVisibility] =
        useState<ColumnVisibilityState>({});
    const [users, setUsers] = useState<string[]>([]);
    const [tags, setTags] = useState<string[]>([]);
    const [statuses, setStatuses] = useState(() => filterFromUrl('status'));
    const [roles, setRoles] = useState(() => filterFromUrl('role'));

    const filteredNodes = useMemo(
        () =>
            nodes.filter(
                (node) =>
                    matchesAny(users, [node.user?.name ?? '']) &&
                    matchesAny(tags, node.tags) &&
                    matchesAny(statuses, deviceStatuses(node)) &&
                    matchesAny(roles, deviceRoles(node)),
            ),
        [nodes, users, tags, statuses, roles],
    );

    const userOptions = [
        ...new Set(nodes.flatMap((node) => node.user?.name ?? [])),
    ].map((name) => ({ value: name, label: name }));

    const tagOptions = [...new Set(nodes.flatMap((node) => node.tags))].map(
        (tag) => ({ value: tag, label: tag }),
    );

    const columns = useMemo(() => buildColumns(baseDomain), [baseDomain]);

    const table = useTable({
        features,
        data: filteredNodes,
        columns,
        getRowId: (node) => node.id,
        sortDescFirst: false,
        state: {
            globalFilter: search,
            sorting,
            rowSelection,
            columnVisibility,
        },
        globalFilterFn: (row, _columnId, query: string) =>
            fuzzyMatches(query, searchableText(row.original)),
        enableGlobalFilter: true,
        getColumnCanGlobalFilter: () => true,
        onGlobalFilterChange: setSearch,
        onSortingChange: setSorting,
        onRowSelectionChange: setRowSelection,
        onColumnVisibilityChange: setColumnVisibility,
    });

    const rows = table.getRowModel().rows;
    const selectedNodes = rows
        .filter((row) => row.getIsSelected())
        .map((row) => row.original);
    const hasFilters =
        search !== '' ||
        [users, tags, statuses, roles].some((filter) => filter.length > 0);

    const clearFilters = () => {
        setSearch('');
        setUsers([]);
        setTags([]);
        setStatuses([]);
        setRoles([]);
    };

    return (
        <div className="flex min-h-0 flex-1 flex-col gap-3">
            <div className="flex flex-wrap items-center gap-2">
                <Input
                    type="search"
                    aria-label="Search devices"
                    placeholder="Search name, IP, user or tag"
                    data-shortcut="search"
                    aria-keyshortcuts="/"
                    className="h-8 w-64"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                />
                <FilterMenu
                    label="User"
                    options={userOptions}
                    selected={users}
                    onChange={setUsers}
                />
                <FilterMenu
                    label="Tag"
                    options={tagOptions}
                    selected={tags}
                    onChange={setTags}
                />
                <FilterMenu
                    label="Status"
                    options={statusOptions}
                    selected={statuses}
                    onChange={setStatuses}
                />
                <FilterMenu
                    label="Role"
                    options={roleOptions}
                    selected={roles}
                    onChange={setRoles}
                />
                {hasFilters && (
                    <Button variant="ghost" size="sm" onClick={clearFilters}>
                        Clear filters
                    </Button>
                )}

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button variant="outline" size="sm" className="ml-auto">
                            <Columns3 className="size-3" />
                            Columns
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        {table
                            .getAllColumns()
                            .filter((tableColumn) => tableColumn.getCanHide())
                            .map((tableColumn) => (
                                <DropdownMenuCheckboxItem
                                    key={tableColumn.id}
                                    checked={tableColumn.getIsVisible()}
                                    onCheckedChange={(visible) =>
                                        tableColumn.toggleVisibility(visible)
                                    }
                                    onSelect={(event) => event.preventDefault()}
                                >
                                    {String(tableColumn.columnDef.header)}
                                </DropdownMenuCheckboxItem>
                            ))}
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            {selectedNodes.length > 0 && (
                <BulkActionsBar
                    nodes={selectedNodes}
                    tagCatalog={tagCatalog}
                    onClear={() => setRowSelection({})}
                />
            )}

            <div className="min-h-0 flex-1 overflow-auto rounded-xl border border-border/70 bg-card surface-raised">
                <table className="w-full text-left text-sm">
                    <thead className="sticky top-0 z-10 bg-card text-xs font-semibold tracking-wider text-muted-foreground uppercase shadow-[inset_0_-1px_0_var(--border)]">
                        {table.getHeaderGroups().map((headerGroup) => (
                            <tr key={headerGroup.id}>
                                {headerGroup.headers.map((header) => {
                                    const sorted = header.column.getIsSorted();

                                    return (
                                        <th
                                            key={header.id}
                                            scope="col"
                                            aria-sort={
                                                sorted === 'asc'
                                                    ? 'ascending'
                                                    : sorted === 'desc'
                                                      ? 'descending'
                                                      : undefined
                                            }
                                            className="px-3 py-2 font-medium whitespace-nowrap"
                                        >
                                            {header.column.getCanSort() ? (
                                                <button
                                                    type="button"
                                                    className="inline-flex items-center gap-1 hover:text-foreground"
                                                    onClick={header.column.getToggleSortingHandler()}
                                                >
                                                    <table.FlexRender
                                                        header={header}
                                                    />
                                                    {sorted === 'asc' && (
                                                        <ArrowUp className="size-3" />
                                                    )}
                                                    {sorted === 'desc' && (
                                                        <ArrowDown className="size-3" />
                                                    )}
                                                </button>
                                            ) : (
                                                <table.FlexRender
                                                    header={header}
                                                />
                                            )}
                                        </th>
                                    );
                                })}
                            </tr>
                        ))}
                    </thead>
                    <tbody>
                        {rows.map((row) => (
                            <tr
                                key={row.id}
                                data-state={
                                    row.getIsSelected() ? 'selected' : undefined
                                }
                                className="border-b border-border/60 transition-colors last:border-0 hover:bg-accent/40 data-[state=selected]:bg-accent/60"
                            >
                                {row.getVisibleCells().map((cell) => (
                                    <td
                                        key={cell.id}
                                        className="px-3 py-2 whitespace-nowrap"
                                    >
                                        <table.FlexRender cell={cell} />
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>

                {rows.length === 0 && (
                    <div className="p-4">
                        {nodes.length === 0 ? (
                            <EmptyState
                                icon={Monitor}
                                title="No devices yet"
                                description="Nothing is registered on this headscale server."
                                action={
                                    <Button variant="outline" size="sm" asChild>
                                        <Link
                                            href={
                                                RegisterDeviceController.index()
                                                    .url
                                            }
                                        >
                                            Register a device
                                        </Link>
                                    </Button>
                                }
                            />
                        ) : (
                            <EmptyState
                                icon={SearchX}
                                title="No devices match these filters"
                                action={
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={clearFilters}
                                    >
                                        Clear filters
                                    </Button>
                                }
                            />
                        )}
                    </div>
                )}
            </div>

            <p className="text-xs text-muted-foreground">
                {rows.length} of {nodes.length} devices
            </p>
        </div>
    );
}
