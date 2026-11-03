import { useSyncExternalStore } from 'react';

const listeners = new Set<() => void>();
let isConnected = true;

const subscribe = (callback: () => void) => {
    listeners.add(callback);

    return () => listeners.delete(callback);
};

export function setConnected(connected: boolean): void {
    if (connected === isConnected) {
        return;
    }

    isConnected = connected;
    listeners.forEach((listener) => listener());
}

export function useConnection(): boolean {
    return useSyncExternalStore(
        subscribe,
        () => isConnected,
        () => true,
    );
}
