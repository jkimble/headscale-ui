import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            headscale?: {
                usesFakeData: boolean;
                pollMs: number;
                baseDomain: string | null;
            };
            headscaleStatus?: App.Data.Headscale.HeadscaleStatusData;
            [key: string]: unknown;
        };
    }
}
