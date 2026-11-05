import { useForm } from '@inertiajs/react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { exitRoutes, isExitRoute } from '@/lib/devices';

export function RouteApproval({ node }: { node: App.Data.Headscale.NodeData }) {
    const form = useForm({ routes: node.approvedRoutes });

    const subnetRoutes = [
        ...new Set([...node.availableRoutes, ...node.approvedRoutes]),
    ].filter((route) => !isExitRoute(route));

    const advertisedExitRoutes = node.availableRoutes.filter(isExitRoute);
    const exitApproved =
        advertisedExitRoutes.length > 0 &&
        advertisedExitRoutes.every((route) => form.data.routes.includes(route));

    const errors = form.errors as Record<string, string | undefined>;
    const routeError =
        errors.routes ??
        Object.entries(errors).find(([key]) => key.startsWith('routes.'))?.[1];

    const toggleRoute = (route: string, checked: boolean) => {
        form.setData(
            'routes',
            checked
                ? [...form.data.routes, route]
                : form.data.routes.filter((item) => item !== route),
        );
    };

    const toggleExit = (checked: boolean) => {
        const others = form.data.routes.filter(
            (route) => !exitRoutes.includes(route),
        );

        form.setData(
            'routes',
            checked ? [...others, ...advertisedExitRoutes] : others,
        );
    };

    if (subnetRoutes.length === 0 && advertisedExitRoutes.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                This device is not advertising any routes.
            </p>
        );
    }

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(DeviceController.updateRoutes(node.id).url, {
                    preserveScroll: true,
                });
            }}
        >
            {advertisedExitRoutes.length > 0 && (
                <div className="grid gap-2">
                    <h3 className="text-sm font-semibold">Exit node</h3>
                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="exit-node"
                            checked={exitApproved}
                            onCheckedChange={(checked) =>
                                toggleExit(checked === true)
                            }
                        />
                        <Label htmlFor="exit-node">
                            Allow other devices to send their traffic through
                            this one
                        </Label>
                    </div>
                </div>
            )}

            {subnetRoutes.length > 0 && (
                <div className="grid gap-2">
                    <h3 className="text-sm font-semibold">Subnet routes</h3>
                    {subnetRoutes.map((route) => (
                        <div key={route} className="flex items-center gap-2">
                            <Checkbox
                                id={`route-${route}`}
                                checked={form.data.routes.includes(route)}
                                onCheckedChange={(checked) =>
                                    toggleRoute(route, checked === true)
                                }
                            />
                            <Label
                                htmlFor={`route-${route}`}
                                className="font-mono text-xs"
                            >
                                {route}
                            </Label>
                            {node.pendingRoutes.includes(route) && (
                                <Badge variant="outline">
                                    Awaiting approval
                                </Badge>
                            )}
                            {!node.availableRoutes.includes(route) && (
                                <span className="text-xs text-muted-foreground">
                                    no longer advertised
                                </span>
                            )}
                        </div>
                    ))}
                </div>
            )}

            <InputError message={routeError} />

            <Button
                type="submit"
                size="sm"
                className="w-fit"
                disabled={form.processing || !form.isDirty}
            >
                Save routes
            </Button>
        </form>
    );
}
