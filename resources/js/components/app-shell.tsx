import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import type { ReactNode } from 'react';
import { SidebarProvider, useSidebar } from '@/components/ui/sidebar';
import type { AppVariant } from '@/types';

type Props = {
    children: ReactNode;
    variant?: AppVariant;
};

export function AppShell({ children, variant = 'sidebar' }: Props) {
    const isOpen = usePage().props.sidebarOpen;

    if (variant === 'header') {
        return (
            <div className="flex min-h-screen w-full flex-col">{children}</div>
        );
    }

    return (
        <SidebarProvider defaultOpen={isOpen}>
            <CloseMobileSidebarOnNavigate />
            {children}
        </SidebarProvider>
    );
}

/**
 * The mobile sidebar is a sheet that lives in the persistent layout, so it
 * would stay open across Inertia visits. Close it whenever the URL changes.
 */
function CloseMobileSidebarOnNavigate() {
    const url = usePage().url;
    const { setOpenMobile } = useSidebar();

    useEffect(() => {
        setOpenMobile(false);
    }, [url, setOpenMobile]);

    return null;
}
