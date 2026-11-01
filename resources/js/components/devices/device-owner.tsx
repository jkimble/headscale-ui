import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';

export function DeviceOwner({
    user,
}: {
    user: App.Data.Headscale.UserData | null;
}) {
    const getInitials = useInitials();

    if (!user) {
        return <span className="text-muted-foreground">No owner</span>;
    }

    const name = user.displayName || user.name;

    return (
        <span className="flex items-center gap-2">
            <Avatar className="size-6">
                <AvatarImage src={user.profilePicUrl} alt="" />
                <AvatarFallback className="text-[10px]">
                    {getInitials(name)}
                </AvatarFallback>
            </Avatar>
            {name}
        </span>
    );
}
