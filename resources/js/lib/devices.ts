type Node = App.Data.Headscale.NodeData;

export type DeviceRole = 'exit' | 'subnet' | 'none';

export const exitRoutes = ['0.0.0.0/0', '::/0'];

export function isExitRoute(route: string): boolean {
    return exitRoutes.includes(route);
}

export function deviceStatuses(node: Node): string[] {
    return [
        node.online ? 'online' : 'offline',
        ...(node.expiryStatus === 'expiring-soon' ? ['expiring'] : []),
        ...(node.isStale ? ['stale'] : []),
    ];
}

export function deviceName(node: Node): string {
    return node.givenName || node.name;
}

export function dnsName(node: Node, baseDomain: string | null): string | null {
    return baseDomain ? `${deviceName(node)}.${baseDomain}` : null;
}

export function deviceRoles(node: Node): DeviceRole[] {
    const roles: DeviceRole[] = [];

    if (node.isExitNode) {
        roles.push('exit');
    }

    if (node.isSubnetRouter) {
        roles.push('subnet');
    }

    return roles.length > 0 ? roles : ['none'];
}

export function searchableText(node: Node): string {
    return [
        node.name,
        node.givenName,
        node.user?.name,
        node.user?.displayName,
        ...node.ipAddresses,
        ...node.tags,
    ]
        .filter(Boolean)
        .join(' ');
}

export const registerMethodLabels: Record<App.Enums.RegisterMethod, string> = {
    REGISTER_METHOD_UNSPECIFIED: 'Unknown',
    REGISTER_METHOD_AUTH_KEY: 'Auth key',
    REGISTER_METHOD_CLI: 'CLI',
    REGISTER_METHOD_OIDC: 'OIDC',
};
