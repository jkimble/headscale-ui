import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

type Props = {
    status: number;
};

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: 'Not allowed',
        description: "You don't have access to this page.",
    },
    404: {
        title: 'Page not found',
        description: "This page doesn't exist, or it has moved.",
    },
    429: {
        title: 'Too many requests',
        description: 'Wait a minute, then try again.',
    },
    500: {
        title: 'Something went wrong',
        description:
            'The app hit an error. The container logs have the details.',
    },
    503: {
        title: 'App unavailable',
        description: 'The app is restarting or down. Try again shortly.',
    },
};

export default function StatusError({ status }: Props) {
    const { title, description } = messages[status] ?? messages[500];

    return (
        <>
            <Head title={title} />
            <div className="flex min-h-svh flex-col items-center justify-center gap-3 bg-background p-8 text-center">
                <p className="text-sm text-muted-foreground">{status}</p>
                <h1 className="text-2xl font-semibold">{title}</h1>
                <p className="max-w-md text-sm text-muted-foreground">
                    {description}
                </p>
                <Button variant="outline" asChild>
                    <Link href={dashboard()}>Back to dashboard</Link>
                </Button>
            </div>
        </>
    );
}
