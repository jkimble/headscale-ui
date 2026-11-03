import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';

export function useNetworkErrorToast(): void {
    useEffect(() => {
        return router.on('networkError', (event) => {
            event.preventDefault();
            toast.error("Can't reach the app. Check that it's running.");
        });
    }, []);
}
