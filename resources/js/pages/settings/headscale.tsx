import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { show } from '@/routes/headscale';

type Props = {
    url: string;
    driver: string;
    keyPrefix: string | null;
    pollMs: number;
    baseDomain: string | null;
};

export default function HeadscaleSettings({
    url,
    driver,
    keyPrefix,
    pollMs,
    baseDomain,
}: Props) {
    const rows = [
        { label: 'Server', value: url || 'Not set' },
        {
            label: 'Data source',
            value: driver === 'fake' ? 'Fake data' : 'Headscale server',
        },
        { label: 'API key', value: keyPrefix ?? 'Not set' },
        { label: 'Refresh every', value: `${pollMs / 1000} seconds` },
        { label: 'Base domain', value: baseDomain ?? 'Not set' },
    ];

    return (
        <>
            <Head title="Headscale settings" />

            <h1 className="sr-only">Headscale settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Headscale settings"
                    description="These come from the app's environment, so change them there and restart."
                />

                <dl className="grid gap-3 text-sm">
                    {rows.map(({ label, value }) => (
                        <div key={label} className="grid gap-0.5">
                            <dt className="text-muted-foreground">{label}</dt>
                            <dd className="font-mono text-xs break-all">
                                {value}
                            </dd>
                        </div>
                    ))}
                </dl>
            </div>
        </>
    );
}

HeadscaleSettings.layout = {
    breadcrumbs: [{ title: 'Headscale settings', href: show() }],
};
