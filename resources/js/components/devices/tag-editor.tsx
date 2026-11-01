import { Link, useForm } from '@inertiajs/react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import PolicyController from '@/actions/App/Http/Controllers/PolicyController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';

type Props = {
    node: App.Data.Headscale.NodeData;
    tagCatalog?: App.Data.Headscale.TagCatalogData;
};

function emptyCatalogMessage(policyReadable: boolean): string {
    return policyReadable
        ? "The policy declares no tags. A tag has to be in the policy's tagOwners before a device can use it."
        : "Headscale could not provide a policy, so no tags are declared. A tag has to be in the policy's tagOwners before a device can use it.";
}

export function TagEditor({ node, tagCatalog }: Props) {
    const form = useForm({ tags: node.tags });

    if (!tagCatalog) {
        return <Skeleton className="h-16 w-full" />;
    }

    const options = [...new Set([...tagCatalog.tags, ...node.tags])];
    const errors = form.errors as Record<string, string | undefined>;
    const tagError =
        errors.tags ??
        Object.entries(errors).find(([key]) => key.startsWith('tags.'))?.[1];

    const toggle = (tag: string, checked: boolean) => {
        form.setData(
            'tags',
            checked
                ? [...form.data.tags, tag]
                : form.data.tags.filter((item) => item !== tag),
        );
    };

    return (
        <form
            className="grid gap-3"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(DeviceController.updateTags(node.id).url, {
                    preserveScroll: true,
                });
            }}
        >
            {tagCatalog.tags.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    {emptyCatalogMessage(tagCatalog.policyReadable)}{' '}
                    <Link href={PolicyController.index()} className="underline">
                        Open the policy
                    </Link>
                </p>
            )}

            {options.map((tag) => (
                <div key={tag} className="flex items-center gap-2">
                    <Checkbox
                        id={`tag-${tag}`}
                        checked={form.data.tags.includes(tag)}
                        onCheckedChange={(checked) =>
                            toggle(tag, checked === true)
                        }
                    />
                    <Label htmlFor={`tag-${tag}`}>{tag}</Label>
                    {!tagCatalog.tags.includes(tag) && (
                        <span className="text-xs text-muted-foreground">
                            not declared in the policy
                        </span>
                    )}
                </div>
            ))}

            <InputError message={tagError} />

            {options.length > 0 && (
                <Button
                    type="submit"
                    size="sm"
                    className="w-fit"
                    disabled={form.processing || !form.isDirty}
                >
                    Save tags
                </Button>
            )}
        </form>
    );
}
