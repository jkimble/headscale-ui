import { Head, Link } from '@inertiajs/react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import { Button } from '@/components/ui/button';

type Props = {
    title: string;
    message: string;
};

export default function HeadscaleError({ title, message }: Props) {
    return (
        <>
            <Head title={title} />
            <div className="flex flex-1 flex-col items-center justify-center gap-3 p-8 text-center">
                <h1 className="text-2xl font-semibold">{title}</h1>
                <p className="max-w-md text-sm text-muted-foreground">
                    {message}
                </p>
                <Button variant="outline" asChild>
                    <Link href={DeviceController.index().url}>
                        Back to devices
                    </Link>
                </Button>
            </div>
        </>
    );
}
