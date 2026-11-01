import { Link } from '@inertiajs/react';
import {
    History,
    Key,
    KeyRound,
    LayoutGrid,
    MonitorSmartphone,
    MonitorUp,
    Route,
    ShieldCheck,
    Users,
    Wrench,
} from 'lucide-react';
import ActivityController from '@/actions/App/Http/Controllers/ActivityController';
import ApiKeyController from '@/actions/App/Http/Controllers/ApiKeyController';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import MaintenanceController from '@/actions/App/Http/Controllers/MaintenanceController';
import PolicyController from '@/actions/App/Http/Controllers/PolicyController';
import PreAuthKeyController from '@/actions/App/Http/Controllers/PreAuthKeyController';
import RegisterDeviceController from '@/actions/App/Http/Controllers/RegisterDeviceController';
import RouteController from '@/actions/App/Http/Controllers/RouteController';
import UserController from '@/actions/App/Http/Controllers/UserController';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Devices',
        href: DeviceController.index(),
        icon: MonitorSmartphone,
    },
    {
        title: 'Register device',
        href: RegisterDeviceController.index(),
        icon: MonitorUp,
    },
    {
        title: 'Routes',
        href: RouteController.index(),
        icon: Route,
    },
    {
        title: 'Users',
        href: UserController.index(),
        icon: Users,
    },
    {
        title: 'Pre-auth keys',
        href: PreAuthKeyController.index(),
        icon: KeyRound,
    },
    {
        title: 'API keys',
        href: ApiKeyController.index(),
        icon: Key,
    },
    {
        title: 'Policy',
        href: PolicyController.index(),
        icon: ShieldCheck,
    },
    {
        title: 'Maintenance',
        href: MaintenanceController.index(),
        icon: Wrench,
    },
    {
        title: 'Activity',
        href: ActivityController(),
        icon: History,
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
