import { TriangleAlert } from 'lucide-react';
import type { ReactNode } from 'react';
import { AccessMatrix } from '@/components/policy/access-matrix';
import { PolicySelector } from '@/components/policy/policy-selector';
import type { NodeNames } from '@/components/policy/policy-selector';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';

type Props = {
    analysis: App.Data.Headscale.PolicyAnalysisData;
};

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid gap-1 sm:grid-cols-[4rem_1fr] sm:gap-3">
            <span className="text-xs text-muted-foreground sm:pt-0.5">
                {label}
            </span>
            <div className="grid min-w-0 gap-1">{children}</div>
        </div>
    );
}

function Item({ children }: { children: ReactNode }) {
    return (
        <li className="grid gap-2 rounded-xl border border-sidebar-border/70 p-3 dark:border-sidebar-border">
            {children}
        </li>
    );
}

function Empty({ children }: { children: ReactNode }) {
    return <p className="text-sm text-muted-foreground">{children}</p>;
}

function portsLabel(destination: App.Data.Headscale.PolicyDestinationData) {
    if (destination.ports.length === 0) {
        return 'no network ports';
    }

    return destination.ports.includes('*')
        ? 'all ports'
        : `ports ${destination.ports.join(', ')}`;
}

function Rules({
    rules,
    nodeNames,
}: {
    rules: App.Data.Headscale.PolicyRuleData[];
    nodeNames: NodeNames;
}) {
    if (rules.length === 0) {
        return <Empty>This policy has no acls or grants.</Empty>;
    }

    return (
        <ul className="grid gap-2">
            {rules.map((rule) => (
                <Item key={rule.number}>
                    <p className="flex items-center gap-2 text-sm font-medium">
                        Rule {rule.number}
                        <Badge variant="secondary">
                            {rule.kind === 'acl' ? 'ACL' : 'Grant'}
                        </Badge>
                    </p>
                    <Row label="From">
                        {rule.sources.map((selector) => (
                            <PolicySelector
                                key={selector.value}
                                selector={selector}
                                nodeNames={nodeNames}
                            />
                        ))}
                    </Row>
                    <Row label="To">
                        {rule.destinations.map((destination) => (
                            <span
                                key={destination.selector.value}
                                className="inline-flex flex-wrap items-center gap-x-2"
                            >
                                <PolicySelector
                                    selector={destination.selector}
                                    nodeNames={nodeNames}
                                />
                                <span className="text-xs font-medium">
                                    {portsLabel(destination)}
                                </span>
                            </span>
                        ))}
                    </Row>
                    {rule.via.length > 0 && (
                        <Row label="Via">
                            <span className="text-sm">
                                {rule.via.join(', ')}
                            </span>
                        </Row>
                    )}
                    {rule.capabilities.length > 0 && (
                        <Row label="Apps">
                            <span className="text-sm break-all">
                                {rule.capabilities.join(', ')}
                            </span>
                        </Row>
                    )}
                </Item>
            ))}
        </ul>
    );
}

export function PolicyOverview({ analysis }: Props) {
    const nodeNames: NodeNames = new Map(
        analysis.matrix.nodes.map((node) => [node.id, node.name]),
    );

    return (
        <div className="grid grid-cols-1 gap-3">
            <p className="text-sm text-muted-foreground">
                This app works this out from the saved policy and your current
                devices. Headscale doesn&apos;t report any of it, so treat it as
                an explanation rather than a guarantee.
            </p>

            {analysis.warnings.length > 0 && (
                <Alert>
                    <TriangleAlert />
                    <AlertTitle>Headscale won&apos;t flag these</AlertTitle>
                    <AlertDescription>
                        <ul className="list-disc pl-4">
                            {analysis.warnings.map((warning) => (
                                <li key={warning}>{warning}</li>
                            ))}
                        </ul>
                    </AlertDescription>
                </Alert>
            )}

            <Tabs defaultValue="matrix">
                <TabsList>
                    <TabsTrigger value="matrix">Access matrix</TabsTrigger>
                    <TabsTrigger value="rules">Rules</TabsTrigger>
                    <TabsTrigger value="groups">Groups</TabsTrigger>
                    <TabsTrigger value="tag-owners">Tag owners</TabsTrigger>
                    <TabsTrigger value="hosts">Hosts</TabsTrigger>
                    <TabsTrigger value="ssh">SSH</TabsTrigger>
                </TabsList>

                <TabsContent value="matrix">
                    <AccessMatrix matrix={analysis.matrix} />
                </TabsContent>

                <TabsContent value="rules">
                    <Rules rules={analysis.rules} nodeNames={nodeNames} />
                </TabsContent>

                <TabsContent value="groups">
                    {analysis.groups.length === 0 ? (
                        <Empty>This policy has no groups.</Empty>
                    ) : (
                        <ul className="grid gap-2">
                            {analysis.groups.map((group) => (
                                <Item key={group.name}>
                                    <p className="font-mono text-sm">
                                        {group.name}
                                    </p>
                                    <Row label="Members">
                                        {group.members.map((member) => (
                                            <PolicySelector
                                                key={member.value}
                                                selector={member}
                                                nodeNames={nodeNames}
                                            />
                                        ))}
                                    </Row>
                                </Item>
                            ))}
                        </ul>
                    )}
                </TabsContent>

                <TabsContent value="tag-owners">
                    {analysis.tagOwners.length === 0 ? (
                        <Empty>This policy declares no tags.</Empty>
                    ) : (
                        <ul className="grid gap-2">
                            {analysis.tagOwners.map((owner) => (
                                <Item key={owner.tag.value}>
                                    <PolicySelector
                                        selector={owner.tag}
                                        nodeNames={nodeNames}
                                    />
                                    <Row label="Owners">
                                        {owner.owners.map((selector) => (
                                            <PolicySelector
                                                key={selector.value}
                                                selector={selector}
                                                nodeNames={nodeNames}
                                            />
                                        ))}
                                    </Row>
                                </Item>
                            ))}
                        </ul>
                    )}
                </TabsContent>

                <TabsContent value="hosts">
                    {analysis.hosts.length === 0 ? (
                        <Empty>This policy has no hosts.</Empty>
                    ) : (
                        <ul className="grid gap-2">
                            {analysis.hosts.map(({ host }) => (
                                <Item key={host.value}>
                                    <PolicySelector
                                        selector={host}
                                        nodeNames={nodeNames}
                                    />
                                </Item>
                            ))}
                        </ul>
                    )}
                </TabsContent>

                <TabsContent value="ssh">
                    {analysis.ssh.length === 0 ? (
                        <Empty>This policy has no SSH rules.</Empty>
                    ) : (
                        <ul className="grid gap-2">
                            {analysis.ssh.map((rule, index) => (
                                <Item key={index}>
                                    <Badge
                                        variant="secondary"
                                        className="w-fit"
                                    >
                                        {rule.action}
                                    </Badge>
                                    <Row label="From">
                                        {rule.sources.map((selector) => (
                                            <PolicySelector
                                                key={selector.value}
                                                selector={selector}
                                                nodeNames={nodeNames}
                                            />
                                        ))}
                                    </Row>
                                    <Row label="To">
                                        {rule.destinations.map((selector) => (
                                            <PolicySelector
                                                key={selector.value}
                                                selector={selector}
                                                nodeNames={nodeNames}
                                            />
                                        ))}
                                    </Row>
                                    <Row label="As">
                                        <span className="font-mono text-sm">
                                            {rule.users.join(', ')}
                                        </span>
                                    </Row>
                                </Item>
                            ))}
                        </ul>
                    )}
                </TabsContent>
            </Tabs>

            {analysis.otherSections.length > 0 && (
                <p className="text-sm text-muted-foreground">
                    Also in this policy, but not explained here:{' '}
                    {analysis.otherSections.join(', ')}.
                </p>
            )}
        </div>
    );
}
