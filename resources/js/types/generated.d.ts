declare namespace App {
namespace Data {
namespace Headscale {
export type ApiKeyData = {
id: string,
prefix: string,
expiration: string | null,
createdAt: string | null,
lastSeen: string | null,
};
export type BackfillResultData = {
changes: string[],
};
export type BulkItemResultData = {
nodeId: string,
nodeName: string,
succeeded: boolean,
message: string | null,
};
export type BulkOperationData = {
id: string,
label: string,
total: number,
status: App.Enums.BulkOperationStatus,
results: App.Data.Headscale.BulkItemResultData[],
failureMessage: string | null,
};
export type CreatedApiKeyData = {
apiKey: string,
};
export type EnrollmentData = {
key: string,
loginServer: string,
command: string,
qrCodeSvg: string,
};
export type ExitNodeData = {
nodeId: string,
nodeName: string,
ownerName: string | null,
online: boolean,
enabled: boolean,
routes: string[],
};
export type HeadscaleStatusData = {
state: App.Enums.HeadscaleHealthState,
message: string,
};
export type HealthData = {
databaseConnectivity: boolean,
};
export type NodeData = {
ipv4: string | null,
ipv6: string | null,
isExitNode: boolean,
isSubnetRouter: boolean,
pendingRoutes: string[],
expiryStatus: App.Enums.NodeExpiryStatus,
id: string,
name: string,
givenName: string,
machineKey: string,
nodeKey: string,
discoKey: string,
ipAddresses: string[],
user: App.Data.Headscale.UserData | null,
lastSeen: string | null,
expiry: string | null,
createdAt: string | null,
preAuthKey: App.Data.Headscale.PreAuthKeyData | null,
registerMethod: App.Enums.RegisterMethod,
online: boolean,
approvedRoutes: string[],
availableRoutes: string[],
subnetRoutes: string[],
tags: string[],
};
export type PolicyData = {
policy: string,
updatedAt: string | null,
};
export type PreAuthKeyData = {
expiryStatus: App.Enums.NodeExpiryStatus,
isMasked: boolean,
id: string,
key: string,
user: App.Data.Headscale.UserData | null,
reusable: boolean,
ephemeral: boolean,
used: boolean,
expiration: string | null,
createdAt: string | null,
aclTags: string[],
};
export type RouteEntryData = {
nodeId: string,
nodeName: string,
ownerName: string | null,
online: boolean,
route: string,
isAdvertised: boolean,
};
export type RouteOverviewData = {
pending: App.Data.Headscale.RouteEntryData[],
approved: App.Data.Headscale.RouteEntryData[],
exitNodes: App.Data.Headscale.ExitNodeData[],
};
export type TagCatalogData = {
policyReadable: boolean,
tags: string[],
};
export type UserData = {
id: string,
name: string,
displayName: string,
email: string,
provider: string,
providerId: string,
profilePicUrl: string,
createdAt: string | null,
};
export type UserSummaryData = {
user: App.Data.Headscale.UserData,
deviceCount: number,
preAuthKeyCount: number,
};
}
}
namespace Enums {
export type BulkNodeAction = 'add-tag' | 'remove-tag' | 'expire' | 'delete' | 'approve-routes';
export type BulkOperationStatus = 'queued' | 'finished' | 'failed';
export type GrpcStatus = 0 | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | 11 | 12 | 13 | 14 | 15 | 16;
export type HeadscaleHealthState = 'healthy' | 'degraded' | 'unreachable';
export type KeyExpiryPreset = '1h' | '1d' | '7d' | '30d' | '90d' | 'custom' | 'never';
export type NodeExpiryAction = 'log-out-now' | 'set-date' | 'disable';
export type NodeExpiryStatus = 'never' | 'active' | 'expiring-soon' | 'expired';
export type RegisterMethod = 'REGISTER_METHOD_UNSPECIFIED' | 'REGISTER_METHOD_AUTH_KEY' | 'REGISTER_METHOD_CLI' | 'REGISTER_METHOD_OIDC';
}
}
declare namespace Illuminate {
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
declare namespace Spatie {
namespace LaravelData {
export type CursorPaginatedDataCollection<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
export type PaginatedDataCollection<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
}
