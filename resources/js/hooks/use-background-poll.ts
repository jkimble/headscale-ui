import { usePoll } from '@inertiajs/react';
import type { ReloadOptions } from '@inertiajs/core';
import { setConnected } from '@/hooks/use-connection';

/**
 * Poll while the tab is visible. A failed poll marks the app as unreachable
 * instead of throwing, and the next successful one clears it.
 */
export function useBackgroundPoll(
    intervalMs: number,
    { onSuccess, ...options }: ReloadOptions,
): void {
    const markUnreachable = (): false => {
        setConnected(false);

        return false;
    };

    usePoll(
        intervalMs,
        {
            ...options,
            onNetworkError: markUnreachable,
            onHttpException: markUnreachable,
            onSuccess: (page) => {
                setConnected(true);
                onSuccess?.(page);
            },
        },
        { background: 'pause', mode: 'rest' },
    );
}
